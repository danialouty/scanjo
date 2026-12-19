<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Patient;
use App\Models\Payment;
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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientPortalController extends Controller
{
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        if (Auth::guard('web')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['user' => Auth::guard('web')->user()]);
            }

            return redirect()->intended(route('public.find-scans'));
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

        if (! in_array(Auth::guard('web')->user()->role, ['patient', 'admin', 'super_admin'], true)) {
            Auth::guard('web')->logout();
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'لا يملك هذا الحساب صلاحية تسجيل الدخول.']);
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

        if ($request->expectsJson()) {
            return response()->json(['user' => $user], 201);
        }

        return redirect()->route('patient.login')->with('status', 'تم إنشاء الحساب بنجاح. سجّلي الدخول للمتابعة.');
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('patient.allergies');

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role']),
            'patient' => $user->patient,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $patient = $user->patient;

        abort_unless($patient, 404, 'Patient profile not found.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'national_number' => ['required', 'string', 'max:255', Rule::unique('patients', 'national_number')->ignore($patient->id)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'sex' => ['nullable', Rule::in(['male', 'female'])],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'medical_conditions' => ['nullable', 'array', 'max:30'],
            'medical_conditions.*' => ['required', 'string', 'max:255'],
            'allergies' => ['nullable', 'array', 'max:30'],
            'allergies.*' => ['required', 'string', 'max:255'],
            'surgeries' => ['nullable', 'array', 'max:30'],
            'surgeries.*' => ['required', 'string', 'max:255'],
            'medications' => ['nullable', 'array', 'max:30'],
            'medications.*' => ['required', 'string', 'max:255'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($data, $user, $patient): void {
            $user->name = $data['name'];
            $user->email = Str::lower(trim($data['email']));
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();

            $patient->fill([
                'national_number' => $data['national_number'],
                'date_of_birth' => $data['date_of_birth'],
                'sex' => $data['sex'] ?? null,
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'medical_conditions' => $data['medical_conditions'] ?? $patient->medical_conditions ?? [],
                'surgeries' => $data['surgeries'] ?? $patient->surgeries ?? [],
                'medications' => $data['medications'] ?? $patient->medications ?? [],
            ])->save();

            if (array_key_exists('allergies', $data)) {
                $allergies = collect($data['allergies'] ?? [])
                    ->map(fn (string $allergy) => trim($allergy))
                    ->filter()
                    ->unique(fn (string $allergy) => mb_strtolower($allergy))
                    ->values();

                $patient->allergies()->delete();
                $patient->allergies()->createMany($allergies->map(fn (string $allergy) => ['allergy_name' => $allergy])->all());
            }
        });

        return response()->json([
            'user' => $user->fresh()->only(['id', 'name', 'email', 'role']),
            'patient' => $patient->fresh()->load('allergies'),
        ]);
    }

    public function myAppointments(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;
        abort_unless($patient, 404, 'Patient profile not found.');

        $appointments = $patient->appointments()
            ->with([
                'procedure:id,name',
                'slot:id,center_device_id,starts_at,ends_at',
                'slot.centerDevice:id,medical_center_id,medical_device_id',
                'slot.centerDevice.medicalCenter:id,name,city,address,phone',
                'slot.centerDevice.medicalDevice:id,name,type',
            ])
            ->latest()
            ->get();

        return response()->json(['data' => $appointments]);
    }

    public function myPayments(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;
        abort_unless($patient, 404, 'Patient profile not found.');

        $payments = Payment::query()
            ->whereHas('appointment', fn ($query) => $query->where('patient_id', $patient->id))
            ->with([
                'appointment:id,patient_id,appointment_slot_id,medical_procedure_id',
                'appointment.procedure:id,name',
                'appointment.slot:id,center_device_id,starts_at',
                'appointment.slot.centerDevice:id,medical_center_id',
                'appointment.slot.centerDevice.medicalCenter:id,name',
            ])
            ->latest()
            ->get(['id', 'appointment_id', 'amount', 'currency', 'payment_method', 'status', 'transaction_reference', 'created_at']);

        return response()->json(['data' => $payments]);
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
