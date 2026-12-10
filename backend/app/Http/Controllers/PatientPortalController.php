<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientPortalController extends Controller
{
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        if (Auth::guard('web')->check()) {
            return response()->json(['message' => 'You are already signed in.'], 409);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'أدخلي البريد الإلكتروني.',
            'email.email' => 'أدخلي بريدًا إلكترونيًا صحيحًا.',
            'password.required' => 'أدخلي كلمة المرور.',
        ]);

        $credentials['email'] = Str::lower(trim($credentials['email']));
        $key = Str::transliterate($credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'تجاوزتِ عدد محاولات الدخول. حاولي مرة أخرى بعد '.RateLimiter::availableIn($key).' ثانية.',
            ]);
        }

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
        }

        if (Auth::guard('web')->user()->role !== 'patient') {
            Auth::guard('web')->logout();
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'هذا الدخول مخصص لحسابات المرضى. استخدمي صفحة دخول الإدارة لحساب الأدمن.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json(['user' => Auth::guard('web')->user()]);
        }

        return redirect()->intended(route('public.find-scans'));
    }

    public function register(Request $request): RedirectResponse|JsonResponse
    {
        if (Auth::guard('web')->check()) {
            return response()->json(['message' => 'You are already signed in.'], 409);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'national_number' => ['required', 'string', 'max:255', 'unique:patients,national_number'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'sex' => ['nullable', 'in:male,female'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'national_number.unique' => 'هذا الرقم الوطني مسجل من قبل.',
            'email.unique' => 'هذا البريد الإلكتروني مسجل من قبل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'role' => 'patient',
            ]);

            Patient::create([
                'user_id' => $user->id,
                'national_number' => $data['national_number'],
                'phone' => $data['phone'],
                'date_of_birth' => $data['date_of_birth'],
                'sex' => $data['sex'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            event(new Registered($user));

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json(['user' => $user], 201);
        }

        return redirect()->route('public.find-scans')->with('status', 'تم إنشاء حسابك بنجاح. يمكنك الآن تصفح الفحوصات وحجز موعد.');
    }

    public function bookAppointment(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->patient()->exists(), 403, 'يجب ربط الحساب بملف مريض لإتمام الحجز.');

        $data = $request->validate([
            'appointment_slot_id' => ['required', 'integer', 'exists:appointment_slots,id'],
            'medical_procedure_id' => ['required', 'integer', 'exists:medical_procedures,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'appointment_slot_id.required' => 'اختاري موعدًا متاحًا.',
            'medical_procedure_id.required' => 'اختاري الإجراء الطبي.',
        ]);

        DB::transaction(function () use ($data, $request): void {
            $slot = AppointmentSlot::query()
                ->with('centerDevice.medicalCenter', 'centerDevice.medicalDevice')
                ->lockForUpdate()
                ->findOrFail($data['appointment_slot_id']);

            if ($slot->status !== 'available' || $slot->starts_at->isPast()) {
                throw ValidationException::withMessages(['appointment_slot_id' => 'هذا الموعد لم يعد متاحًا. اختاري موعدًا آخر.']);
            }

            $center = $slot->centerDevice->medicalCenter;
            $device = $slot->centerDevice->medicalDevice;
            $procedureIsAvailable = $center->procedures()->whereKey($data['medical_procedure_id'])->exists()
                && $device->procedures()->whereKey($data['medical_procedure_id'])->exists();

            if (! $procedureIsAvailable) {
                throw ValidationException::withMessages(['medical_procedure_id' => 'الإجراء المختار غير متاح لهذا الجهاز أو المركز.']);
            }

            Appointment::create([
                'patient_id' => $request->user()->patient->id,
                'appointment_slot_id' => $slot->id,
                'medical_procedure_id' => $data['medical_procedure_id'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            $slot->update(['status' => 'booked']);
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم إرسال طلب الحجز للمركز، وسيظهر بانتظار التأكيد.']);
        }

        return redirect()->route('public.find-scans')->with('status', 'تم إرسال طلب الحجز للمركز، وسيظهر بانتظار التأكيد.');
    }

    public function uploadPrescription(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->patient()->exists(), 403, 'يجب ربط الحساب بملف مريض لرفع الإحالة.');

        $data = $request->validate([
            'referral' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'scan_name' => ['nullable', 'string', 'max:255'],
        ], [
            'referral.required' => 'اختاري صورة أو ملف PDF للإحالة الطبية.',
            'referral.mimes' => 'نوع الملف غير مدعوم. ارفعي صورة أو ملف PDF.',
            'referral.max' => 'حجم الملف يجب ألا يتجاوز 10 ميغابايت.',
        ]);

        $path = $request->file('referral')->store('prescriptions');

        Prescription::create([
            'patient_id' => $request->user()->patient->id,
            'image_path' => $path,
            'ai_result' => $data['scan_name'] ?? null,
            'analysis_status' => 'pending',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم حفظ الإحالة بأمان. سيبقى تحليلها بانتظار المعالجة، ويمكنك البحث عن اسم الفحص يدويًا.'], 201);
        }

        return redirect()->route('public.prescription')->with('status', 'تم حفظ الإحالة بأمان. سيبقى تحليلها بانتظار المعالجة، ويمكنك البحث عن اسم الفحص يدويًا.');
    }
}
