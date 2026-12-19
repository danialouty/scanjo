<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\StripeCheckoutController;
use App\Http\Controllers\PublicAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicAppController::class, 'show'])->name('public.home');
Route::get('/find-scan', [PublicAppController::class, 'show'])->name('public.find-scans');
Route::get('/discover-centers', [PublicAppController::class, 'show'])->name('public.centers');
Route::get('/compare-options', [PublicAppController::class, 'show'])->name('public.compare');
Route::get('/device-info/{centerDevice}', [PublicAppController::class, 'show'])->name('public.device-info');
Route::get('/understand-prescription', [PublicAppController::class, 'show'])->name('public.prescription');
Route::get('/patient/profile', [PublicAppController::class, 'show'])->name('patient.profile');

Route::middleware('guest')->group(function () {
    Route::get('/patient/login', [PublicAppController::class, 'show'])->name('patient.login');
    Route::post('/patient/login', [PatientPortalController::class, 'login'])->name('patient.login.store');
    Route::get('/patient/register', [PublicAppController::class, 'show'])->name('patient.register');
    Route::post('/patient/register', [PatientPortalController::class, 'register'])->name('patient.register.store');
});

Route::middleware(['auth', 'role:patient'])->group(function () {
    Route::post('/patient/appointments', [StripeCheckoutController::class, 'create'])->name('patient.appointments.store');
    Route::post('/patient/prescriptions', [PatientPortalController::class, 'uploadPrescription'])->name('patient.prescriptions.store');
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::view('/dashboard/medical-centers', 'admin.medical-centers.index')->name('admin.centers');
    Route::view('/dashboard/users', 'admin.users.index')->name('admin.users');
    Route::view('/dashboard/patients', 'admin.resource-list', [
        'title' => 'المرضى', 'endpoint' => '/api/admin/patients', 'searchPlaceholder' => 'ابحث بالاسم أو البريد أو الرقم الوطني',
        'columns' => [
            ['key' => 'user.name', 'label' => 'اسم المريض'], ['key' => 'user.email', 'label' => 'البريد الإلكتروني'],
            ['key' => 'national_number', 'label' => 'الرقم الوطني'], ['key' => 'date_of_birth', 'label' => 'تاريخ الميلاد', 'format' => 'date'],
            ['key' => 'sex', 'label' => 'الجنس', 'format' => 'sex'], ['key' => 'address', 'label' => 'العنوان'],
        ],
        'filters' => [
            ['name' => 'sex', 'label' => 'الجنس', 'options' => [['value' => 'female', 'label' => 'أنثى'], ['value' => 'male', 'label' => 'ذكر']]],
            ['name' => 'date_from', 'label' => 'تاريخ الميلاد من', 'type' => 'date'], ['name' => 'date_to', 'label' => 'تاريخ الميلاد إلى', 'type' => 'date'],
        ],
    ])->name('admin.patients');
    Route::view('/dashboard/appointments', 'admin.resource-list', [
        'title' => 'المواعيد', 'endpoint' => '/api/admin/appointments', 'searchPlaceholder' => 'ابحث باسم المريض أو الإجراء أو المركز', 'editableStatus' => true,
        'columns' => [
            ['key' => 'patient.user.name', 'label' => 'المريض'], ['key' => 'procedure.name', 'label' => 'الإجراء'],
            ['key' => 'slot.center_device.medical_center.name', 'label' => 'المركز'], ['key' => 'slot.center_device.medical_device.name', 'label' => 'الجهاز'],
            ['key' => 'slot.starts_at', 'label' => 'موعد الزيارة', 'format' => 'date'], ['key' => 'status', 'label' => 'الحالة', 'format' => 'status'],
        ],
        'filters' => [
            ['name' => 'status', 'label' => 'الحالة', 'options' => [
            ['value' => 'pending', 'label' => 'بانتظار التأكيد'], ['value' => 'confirmed', 'label' => 'مؤكد'],
            ['value' => 'rejected', 'label' => 'مرفوض'], ['value' => 'cancelled', 'label' => 'ملغي'], ['value' => 'completed', 'label' => 'مكتمل'],
            ]],
            ['name' => 'center_id', 'label' => 'المركز', 'source' => 'centers'],
            ['name' => 'date_from', 'label' => 'موعد من', 'type' => 'date'], ['name' => 'date_to', 'label' => 'موعد إلى', 'type' => 'date'],
        ],
    ])->name('admin.appointments');
    Route::view('/dashboard/payments', 'admin.resource-list', [
        'title' => 'حركات الدفع', 'endpoint' => '/api/admin/payments', 'searchPlaceholder' => 'ابحث برقم العملية أو اسم المريض',
        'columns' => [
            ['key' => 'transaction_reference', 'label' => 'رقم العملية'], ['key' => 'appointment.patient.user.name', 'label' => 'المريض'],
            ['key' => 'appointment.procedure.name', 'label' => 'الإجراء'], ['key' => 'amount', 'label' => 'المبلغ', 'format' => 'money'],
            ['key' => 'payment_method', 'label' => 'طريقة الدفع'], ['key' => 'status', 'label' => 'الحالة', 'format' => 'status'],
            ['key' => 'created_at', 'label' => 'التاريخ', 'format' => 'date'],
        ],
        'filters' => [
            ['name' => 'status', 'label' => 'حالة الدفع', 'options' => [
            ['value' => 'pending', 'label' => 'قيد الانتظار'], ['value' => 'successful', 'label' => 'ناجح'],
            ['value' => 'failed', 'label' => 'فاشل'], ['value' => 'refunded', 'label' => 'مسترد'],
            ]],
            ['name' => 'center_id', 'label' => 'المركز', 'source' => 'centers'],
            ['name' => 'payment_method', 'label' => 'طريقة الدفع', 'source' => 'payment_methods', 'valueKey' => 'id', 'labelKey' => 'name'],
            ['name' => 'date_from', 'label' => 'تاريخ الدفع من', 'type' => 'date'], ['name' => 'date_to', 'label' => 'تاريخ الدفع إلى', 'type' => 'date'],
        ],
    ])->name('admin.payments');
    Route::view('/dashboard/devices', 'admin.resource-list', [
        'title' => 'الأجهزة الطبية', 'endpoint' => '/api/admin/medical-devices', 'searchPlaceholder' => 'ابحث باسم الجهاز أو نوعه أو المركز',
        'columns' => [
            ['key' => 'name', 'label' => 'الجهاز'], ['key' => 'type', 'label' => 'النوع'],
            ['key' => 'center_devices_count', 'label' => 'عدد المراكز'], ['key' => 'procedure_devices_count', 'label' => 'الإجراءات المرتبطة'],
            ['key' => 'description', 'label' => 'الوصف'],
        ],
        'filters' => [
            ['name' => 'type', 'label' => 'نوع الجهاز', 'source' => 'device_types', 'valueKey' => 'id', 'labelKey' => 'name'],
            ['name' => 'center_id', 'label' => 'المركز', 'source' => 'centers'],
        ],
    ])->name('admin.devices');
    Route::view('/dashboard/procedures', 'admin.resource-list', [
        'title' => 'الإجراءات الطبية', 'endpoint' => '/api/admin/medical-procedures', 'searchPlaceholder' => 'ابحث باسم الإجراء أو المركز',
        'columns' => [
            ['key' => 'name', 'label' => 'الإجراء'], ['key' => 'center_procedures_count', 'label' => 'عدد المراكز'],
            ['key' => 'procedure_devices_count', 'label' => 'الأجهزة المطلوبة'], ['key' => 'description', 'label' => 'الوصف'],
        ],
        'filters' => [['name' => 'center_id', 'label' => 'المركز', 'source' => 'centers']],
    ])->name('admin.procedures');
    Route::view('/dashboard/appointment-slots', 'admin.resource-list', [
        'title' => 'الفترات المتاحة', 'endpoint' => '/api/admin/appointment-slots', 'searchPlaceholder' => 'ابحث باسم المركز أو الجهاز',
        'columns' => [
            ['key' => 'center_device.medical_center.name', 'label' => 'المركز'], ['key' => 'center_device.medical_device.name', 'label' => 'الجهاز'],
            ['key' => 'starts_at', 'label' => 'تبدأ', 'format' => 'date'], ['key' => 'ends_at', 'label' => 'تنتهي', 'format' => 'date'],
            ['key' => 'status', 'label' => 'الحالة', 'format' => 'status'],
        ],
        'filters' => [
            ['name' => 'status', 'label' => 'الحالة', 'options' => [
            ['value' => 'available', 'label' => 'متاحة'], ['value' => 'booked', 'label' => 'محجوزة'], ['value' => 'blocked', 'label' => 'محجوبة'],
            ]], ['name' => 'center_id', 'label' => 'المركز', 'source' => 'centers'],
            ['name' => 'date_from', 'label' => 'تاريخ الفترة من', 'type' => 'date'], ['name' => 'date_to', 'label' => 'تاريخ الفترة إلى', 'type' => 'date'],
        ],
    ])->name('admin.slots');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
