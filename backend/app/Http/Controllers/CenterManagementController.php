<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\CenterDevice;
use App\Models\CenterProcedure;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\MedicalCenter;
use App\Models\MedicalProcedure;
use App\Models\ProcedureDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CenterManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $centers = $this->managedCenters($request)->with([
            'procedures:id,name',
            'centerDevices.medicalDevice:id,name,type',
            'centerDevices.medicalDevice.procedures:id,name',
            'centerDevices.appointmentSlots' => fn ($slots) => $slots->where('starts_at', '>=', now()->subDay())->orderBy('starts_at'),
            'centerDevices.appointmentSlots.appointments.patient.user:id,name',
            'centerDevices.appointmentSlots.appointments.procedure:id,name',
            'centerDevices.appointmentSlots.appointments.payments:id,appointment_id,amount,currency,status',
        ])->get();

        return response()->json(['centers' => $centers->map(fn (MedicalCenter $center) => [
            'id' => $center->id,
            'name' => $center->name,
            'procedures' => $center->procedures->map(fn ($procedure) => [
                'id' => $procedure->id,
                'name' => $procedure->name,
                'is_generic' => str_contains(mb_strtolower($procedure->name), 'diagnostic radiology') || str_contains($procedure->name, 'الأشعة التشخيصية'),
                'full_price' => $procedure->pivot->full_price,
                'deposit_percentage' => $procedure->pivot->deposit_percentage,
            ])->values(),
            'devices' => $center->centerDevices->map(fn (CenterDevice $device) => [
                'id' => $device->id,
                'name' => $device->medicalDevice->name,
                'type' => $device->medicalDevice->type,
                'status' => $device->status,
                'assigned_procedure_ids' => $device->medicalDevice->procedures->pluck('id')->values(),
                'available_procedures' => $device->medicalDevice->type === 'Radiology'
                    ? MedicalProcedure::query()->whereHas('devices')->whereNotIn('name', ['Diagnostic Radiology', 'الأشعة التشخيصية'])->orderBy('name')->get(['id', 'name'])->values()
                    : $device->medicalDevice->procedures->reject(fn ($procedure) => in_array($procedure->name, ['Diagnostic Radiology', 'الأشعة التشخيصية'], true))->values(),
                'slots' => $device->appointmentSlots->map(fn (AppointmentSlot $slot) => [
                    'id' => $slot->id,
                    'starts_at' => $slot->starts_at->toISOString(),
                    'ends_at' => $slot->ends_at->toISOString(),
                    'status' => $slot->status,
                    'appointments' => $slot->appointments->map(fn (Appointment $appointment) => [
                        'id' => $appointment->id,
                        'status' => $appointment->status,
                        'patient_name' => $appointment->patient->user->name,
                        'procedure_name' => $appointment->procedure->name,
                        'payment_status' => $appointment->payments->first()?->status ?? 'pending',
                        'payment_amount' => $appointment->payments->first()?->amount,
                        'currency' => $appointment->payments->first()?->currency ?? 'JOD',
                    ])->values(),
                ])->values(),
            ])->values(),
        ])->values()]);
    }

    public function updatePricing(Request $request, MedicalCenter $center, MedicalProcedure $procedure): JsonResponse
    {
        abort_unless($this->managedCenters($request)->whereKey($center->id)->exists(), 403);

        $data = $request->validate([
            'full_price' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'deposit_percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);

        $centerProcedure = CenterProcedure::query()
            ->where('medical_center_id', $center->id)
            ->where('medical_procedure_id', $procedure->id)
            ->firstOrFail();
        $centerProcedure->update($data);

        return response()->json(['message' => 'تم تحديث سعر الفحص ونسبة العربون.']);
    }

    public function addProcedure(Request $request, CenterDevice $centerDevice): JsonResponse
    {
        abort_unless($this->managedCenters($request)->whereKey($centerDevice->medical_center_id)->exists(), 403);
        $data = $request->validate(['medical_procedure_id' => ['required', 'integer', 'exists:medical_procedures,id']]);

        $procedure = MedicalProcedure::query()->whereHas('devices')->findOrFail($data['medical_procedure_id']);
        if ($centerDevice->medicalDevice->type !== 'Radiology') {
            abort_unless($centerDevice->medicalDevice->procedures()->whereKey($procedure->id)->exists(), 422, 'This scan does not match the selected device.');
        }

        CenterProcedure::query()->firstOrCreate([
            'medical_center_id' => $centerDevice->medical_center_id,
            'medical_procedure_id' => $procedure->id,
        ]);
        ProcedureDevice::query()->firstOrCreate([
            'medical_device_id' => $centerDevice->medical_device_id,
            'medical_procedure_id' => $procedure->id,
        ]);

        return response()->json(['message' => 'تمت إضافة الفحص إلى الخدمات التي أكدها المركز.'], 201);
    }

    public function updateDeviceStatus(Request $request, CenterDevice $centerDevice): JsonResponse
    {
        abort_unless($this->managedCenters($request)->whereKey($centerDevice->medical_center_id)->exists(), 403);
        $data = $request->validate(['status' => ['required', 'in:available,maintenance,unavailable']]);
        $centerDevice->update(['status' => $data['status']]);

        return response()->json(['message' => 'تم تحديث حالة الجهاز.']);
    }

    public function storeSlot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'center_device_id' => ['required', 'integer', 'exists:center_devices,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $slot = DB::transaction(function () use ($request, $data): AppointmentSlot {
            $device = CenterDevice::query()->lockForUpdate()->findOrFail($data['center_device_id']);
            abort_unless($this->managedCenters($request)->whereKey($device->medical_center_id)->exists(), 403);
            abort_unless($device->status === 'available', 422, 'لا يمكن نشر مواعيد لجهاز غير متاح.');

            $overlap = AppointmentSlot::query()
                ->where('center_device_id', $device->id)
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'يتعارض هذا الموعد مع فترة أخرى على الجهاز نفسه.']);
            }

            return AppointmentSlot::query()->create($data + ['status' => 'available']);
        });

        return response()->json(['data' => [
            'id' => $slot->id,
            'starts_at' => $slot->starts_at->toISOString(),
            'ends_at' => $slot->ends_at->toISOString(),
            'status' => $slot->status,
        ]], 201);
    }

    public function destroySlot(Request $request, AppointmentSlot $appointmentSlot): JsonResponse
    {
        $appointmentSlot->load('centerDevice');
        abort_unless($this->managedCenters($request)->whereKey($appointmentSlot->centerDevice->medical_center_id)->exists(), 403);

        if ($appointmentSlot->appointments()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف فترة مرتبطة بطلب حجز.'], 409);
        }

        $appointmentSlot->delete();

        return response()->json(['message' => 'تم حذف الموعد المتاح.']);
    }

    public function updateAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,rejected']]);
        $appointment->load('slot.centerDevice', 'payments');
        abort_unless($this->managedCenters($request)->whereKey($appointment->slot->centerDevice->medical_center_id)->exists(), 403);

        $payment = $appointment->payments->first();
        if (! $payment || $payment->status !== 'successful') {
            return response()->json(['message' => 'لا يمكن مراجعة الطلب قبل نجاح دفع العربون.'], 409);
        }

        if ($data['status'] === 'confirmed') {
            $conflict = Appointment::query()->where('appointment_slot_id', $appointment->appointment_slot_id)
                ->whereKeyNot($appointment->id)->whereIn('status', ['pending', 'confirmed'])->exists();
            if ($conflict) return response()->json(['message' => 'هذا الموعد مرتبط بطلب آخر.'], 409);
        } else {
            $secret = config('services.stripe.secret');
            abort_unless(config('services.stripe.test_mode') && is_string($secret) && str_starts_with($secret, 'sk_test_'), 503, 'Stripe test mode is not configured.');
            abort_unless($payment->stripe_payment_intent_id, 409, 'Stripe has not returned a refundable payment reference yet.');
            $refund = \Illuminate\Support\Facades\Http::asForm()->withBasicAuth($secret, '')
                ->withHeaders(['Idempotency-Key' => 'scanjo-center-reject-'.$appointment->id])
                ->timeout(20)->post('https://api.stripe.com/v1/refunds', ['payment_intent' => $payment->stripe_payment_intent_id]);
            $refund->throw();
            if (($refund->json('status') ?? null) !== 'succeeded' && ($refund->json('status') ?? null) !== 'pending') {
                return response()->json(['message' => 'Stripe did not accept the test refund.'], 502);
            }
            $payment->update(['status' => 'refunded']);
        }

        DB::transaction(function () use ($appointment, $data): void {
            $appointment->update(['status' => $data['status']]);
            if ($data['status'] === 'rejected') {
                $appointment->slot()->update(['status' => 'available']);
            } else {
                $appointment->slot()->update(['status' => 'booked']);
            }
        });

        return response()->json(['message' => $data['status'] === 'confirmed' ? 'تم تأكيد الموعد.' : 'تم رفض الطلب وإرجاع العربون التجريبي.']);
    }

    private function managedCenters(Request $request)
    {
        $user = $request->user();
        $query = MedicalCenter::query();

        if ($user->role !== 'super_admin') {
            $query->whereHas('adminUsers', fn ($users) => $users->whereKey($user->id));
        }

        return $query;
    }
}
