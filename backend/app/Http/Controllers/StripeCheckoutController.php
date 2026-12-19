<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\CenterProcedure;
use App\Models\Payment;
use App\Models\MedicalProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class StripeCheckoutController extends Controller
{
    public function create(Request $request): JsonResponse
    {
        abort_unless($request->user()->patient()->exists(), 403, 'يجب تسجيل الدخول بحساب مريض لإتمام الحجز.');
        $this->ensureTestStripeIsConfigured();

        $data = $request->validate([
            'appointment_slot_id' => ['required', 'integer', 'exists:appointment_slots,id'],
            'medical_procedure_id' => ['required', 'integer', 'exists:medical_procedures,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($data, $request): array {
            $slot = AppointmentSlot::query()->with('centerDevice.medicalCenter', 'centerDevice.medicalDevice')
                ->lockForUpdate()->findOrFail($data['appointment_slot_id']);

            if ($slot->status !== 'available' || $slot->starts_at->isPast() || $slot->centerDevice->status !== 'available') {
                throw ValidationException::withMessages(['appointment_slot_id' => 'هذا الموعد لم يعد متاحًا. اختاري موعدًا آخر.']);
            }

            $center = $slot->centerDevice->medicalCenter;
            $device = $slot->centerDevice->medicalDevice;
            $procedureAvailable = $center->procedures()->whereKey($data['medical_procedure_id'])->exists()
                && $device->procedures()->whereKey($data['medical_procedure_id'])->exists();
            if (! $procedureAvailable) {
                throw ValidationException::withMessages(['medical_procedure_id' => 'هذا الفحص غير متاح في المركز أو على الجهاز المختار.']);
            }

            $procedure = MedicalProcedure::query()->findOrFail($data['medical_procedure_id']);
            if (str_contains(mb_strtolower($procedure->name), 'diagnostic radiology') || str_contains($procedure->name, 'الأشعة التشخيصية')) {
                throw ValidationException::withMessages(['medical_procedure_id' => 'اختاري نوع التصوير المحدد قبل الحجز.']);
            }

            $pricing = CenterProcedure::query()->where('medical_center_id', $center->id)
                ->where('medical_procedure_id', $data['medical_procedure_id'])->first();
            if (! $pricing || ! $pricing->full_price || ! $pricing->deposit_percentage) {
                throw ValidationException::withMessages(['medical_procedure_id' => 'لم يحدد المركز سعر الفحص ونسبة العربون بعد.']);
            }

            $totalPrice = (float) $pricing->full_price;
            $depositAmount = round($totalPrice * (float) $pricing->deposit_percentage / 100, 3);
            if ($depositAmount <= 0) {
                throw ValidationException::withMessages(['medical_procedure_id' => 'قيمة العربون غير صالحة.']);
            }

            $appointment = Appointment::query()->create([
                'patient_id' => $request->user()->patient->id,
                'appointment_slot_id' => $slot->id,
                'medical_procedure_id' => $data['medical_procedure_id'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            $payment = Payment::query()->create([
                'appointment_id' => $appointment->id,
                'amount' => $depositAmount,
                'currency' => 'JOD',
                'payment_method' => 'stripe',
                'status' => 'pending',
            ]);
            $slot->update(['status' => 'booked']);
            $frontend = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/');
            $successUrl = $frontend.'/checkout-result?session_id={CHECKOUT_SESSION_ID}';
            $cancelUrl = $frontend.'/checkout-result?cancelled=1&session_id={CHECKOUT_SESSION_ID}';
            $amountMinor = (int) round($depositAmount * (int) config('services.stripe.minor_unit', 1000));

            try {
                $stripeSession = Http::asForm()->withBasicAuth(config('services.stripe.secret'), '')
                    ->timeout(20)->post('https://api.stripe.com/v1/checkout/sessions', [
                        'mode' => 'payment',
                        'payment_method_types' => ['card'],
                        'success_url' => $successUrl,
                        'cancel_url' => $cancelUrl,
                        'expires_at' => now()->addMinutes(30)->timestamp,
                        'line_items' => [[
                            'quantity' => 1,
                            'price_data' => [
                                'currency' => 'jod',
                                'unit_amount' => $amountMinor,
                                'product_data' => ['name' => $procedure->name.' - '.$center->name.' deposit'],
                            ],
                        ]],
                        'metadata' => [
                            'payment_id' => (string) $payment->id,
                            'appointment_id' => (string) $appointment->id,
                        ],
                        'payment_intent_data' => [
                            'description' => 'ScanJO appointment deposit',
                            'metadata' => ['appointment_id' => (string) $appointment->id],
                        ],
                    ]);
                $stripeSession->throw();
            } catch (\Throwable $exception) {
                report($exception);
                throw new ServiceUnavailableHttpException(null, 'تعذر إنشاء جلسة الدفع التجريبية. تحققي من مفاتيح Stripe التجريبية وحاولي مرة أخرى.');
            }

            $session = $stripeSession->json();
            if (empty($session['id']) || empty($session['url'])) {
                throw new ServiceUnavailableHttpException(null, 'لم يرجع Stripe رابط دفع صالحًا.');
            }

            $payment->update(['stripe_checkout_session_id' => $session['id']]);

            return ['checkout_url' => $session['url'], 'payment_id' => $payment->id, 'deposit_amount' => $depositAmount];
        });

        return response()->json($result, 201);
    }

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate(['session_id' => ['required', 'string', 'starts_with:cs_','max:255']]);
        $payment = $this->ownedPayment($request, $data['session_id']);
        $session = $this->retrieveSession($data['session_id']);
        $this->syncSession($payment, $session);

        return response()->json($this->paymentSummary($payment->fresh()));
    }

    public function cancel(Request $request): JsonResponse
    {
        $data = $request->validate(['session_id' => ['required', 'string', 'starts_with:cs_','max:255']]);
        $payment = $this->ownedPayment($request, $data['session_id']);
        $session = $this->retrieveSession($data['session_id']);

        if (($session['payment_status'] ?? null) === 'paid') {
            $this->syncSession($payment, $session);
            return response()->json($this->paymentSummary($payment->fresh()));
        }

        if (($session['status'] ?? null) === 'open') {
            $expired = Http::asForm()->withBasicAuth(config('services.stripe.secret'), '')
                ->timeout(15)->post('https://api.stripe.com/v1/checkout/sessions/'.$data['session_id'].'/expire');
            $expired->throw();
            $session = $expired->json();
        }

        $this->syncSession($payment, $session);

        return response()->json($this->paymentSummary($payment->fresh()));
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');
        abort_unless($secret && ! str_contains($secret, 'replace_me'), 503, 'Stripe webhook signing secret is not configured.');
        abort_unless($this->validSignature($request, $secret), 400, 'Invalid Stripe signature.');

        $event = $request->json()->all();
        $type = $event['type'] ?? '';
        $session = $event['data']['object'] ?? [];
        if (! str_starts_with($type, 'checkout.session.') || empty($session['id'])) {
            return response()->json(['received' => true]);
        }
        abort_if(($session['livemode'] ?? false) === true, 400, 'Live Stripe events are disabled in test mode.');

        $payment = Payment::query()->where('stripe_checkout_session_id', $session['id'])->first();
        if (! $payment) return response()->json(['received' => true]);

        $this->syncSession($payment, $session, $type);

        return response()->json(['received' => true]);
    }

    private function ensureTestStripeIsConfigured(): void
    {
        $secret = config('services.stripe.secret');
        if (! config('services.stripe.test_mode') || ! $secret || ! str_starts_with($secret, 'sk_test_') || str_contains($secret, 'replace_me')) {
            throw new ServiceUnavailableHttpException(null, 'Stripe test mode is not configured. Add a valid STRIPE_SECRET beginning with sk_test_ to the backend .env file.');
        }
    }

    private function retrieveSession(string $sessionId): array
    {
        $this->ensureTestStripeIsConfigured();
        $response = Http::withBasicAuth(config('services.stripe.secret'), '')
            ->timeout(15)->get('https://api.stripe.com/v1/checkout/sessions/'.$sessionId);
        $response->throw();
        return $response->json();
    }

    private function ownedPayment(Request $request, string $sessionId): Payment
    {
        return Payment::query()->where('stripe_checkout_session_id', $sessionId)
            ->whereHas('appointment', fn ($appointments) => $appointments->where('patient_id', $request->user()->patient->id))
            ->firstOrFail();
    }

    private function syncSession(Payment $payment, array $session, ?string $eventType = null): void
    {
        DB::transaction(function () use ($payment, $session, $eventType): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'refunded') return;

            $paid = ($session['payment_status'] ?? null) === 'paid'
                && in_array($eventType, [null, 'checkout.session.completed', 'checkout.session.async_payment_succeeded'], true);
            if ($paid) {
                $payment->update([
                    'status' => 'successful',
                    'stripe_payment_intent_id' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null,
                    'transaction_reference' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : $session['id'],
                ]);
                return;
            }

            $expiredOrFailed = in_array($eventType, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)
                || ($session['status'] ?? null) === 'expired';
            if ($expiredOrFailed && $payment->status === 'pending') {
                $payment->update(['status' => 'failed']);
                $appointment = $payment->appointment()->lockForUpdate()->first();
                if ($appointment && $appointment->status === 'pending') {
                    $appointment->update(['status' => 'cancelled']);
                    $slot = $appointment->slot()->lockForUpdate()->first();
                    if ($slot && ! $slot->appointments()->whereIn('status', ['pending', 'confirmed'])->exists()) {
                        $slot->update(['status' => 'available']);
                    }
                }
            }
        });
    }

    private function paymentSummary(Payment $payment): array
    {
        return [
            'status' => $payment->status,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'appointment_status' => $payment->appointment()->value('status'),
        ];
    }

    private function validSignature(Request $request, string $secret): bool
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, null);
            if ($key === 't') $timestamp = $value;
            if ($key === 'v1' && $value) $signatures[] = $value;
        }
        if (! $timestamp || ! $signatures || abs(now()->timestamp - (int) $timestamp) > 300) return false;

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) return true;
        }

        return false;
    }
}
