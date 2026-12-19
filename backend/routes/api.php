<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentSlotController;
use App\Http\Controllers\CenterManagementController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\MedicalCenterController;
use App\Http\Controllers\MedicalDeviceController;
use App\Http\Controllers\MedicalProcedureController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\GoogleImagingPlacesController;
use App\Http\Controllers\StripeCheckoutController;
use Illuminate\Support\Facades\Auth;

Route::get('/user', function (Request $request) {
    return response()->json($request->user());
})->middleware('auth:sanctum');

Route::prefix('public')->group(function () {
    Route::get('/referral-options', [ReferralController::class, 'publicOptions']);
    Route::get('/find-scans', [PublicSiteController::class, 'findScans']);
    Route::get('/centers', [PublicSiteController::class, 'centers']);
    Route::get('/centers/{center}', [PublicSiteController::class, 'centerProfile']);
    Route::get('/compare', [PublicSiteController::class, 'compare']);
    Route::get('/device-info/{centerDevice}', [PublicSiteController::class, 'deviceInfo']);
    Route::get('/prescriptions', [PublicSiteController::class, 'prescription'])->middleware('auth:sanctum');
});

Route::post('/patient/login', [PatientPortalController::class, 'login']);
Route::post('/patient/register', [PatientPortalController::class, 'register']);
Route::post('/stripe/webhook', [StripeCheckoutController::class, 'webhook']);

Route::middleware(['auth:sanctum', 'role:patient'])->group(function () {
    Route::get('/patient/profile', [PatientPortalController::class, 'profile']);
    Route::put('/patient/profile', [PatientPortalController::class, 'updateProfile']);
    Route::get('/patient/appointments', [PatientPortalController::class, 'myAppointments']);
    Route::get('/patient/payments', [PatientPortalController::class, 'myPayments']);
    Route::post('/patient/appointments', [StripeCheckoutController::class, 'create']);
    Route::get('/patient/checkout-status', [StripeCheckoutController::class, 'status']);
    Route::post('/patient/checkout-cancel', [StripeCheckoutController::class, 'cancel']);
    Route::post('/patient/prescriptions', [PatientPortalController::class, 'uploadPrescription']);
    Route::get('/patient/referral-options', [ReferralController::class, 'options']);
    Route::get('/patient/imaging-places', GoogleImagingPlacesController::class)->middleware('throttle:6,1');
});

Route::middleware(['auth:sanctum', 'role:admin,super_admin'])->prefix('center/management')->group(function () {
    Route::get('/', [CenterManagementController::class, 'index']);
    Route::put('/centers/{center}/procedures/{procedure}/pricing', [CenterManagementController::class, 'updatePricing']);
    Route::post('/devices/{centerDevice}/procedures', [CenterManagementController::class, 'addProcedure']);
    Route::patch('/devices/{centerDevice}/status', [CenterManagementController::class, 'updateDeviceStatus']);
    Route::post('/slots', [CenterManagementController::class, 'storeSlot']);
    Route::delete('/slots/{appointmentSlot}', [CenterManagementController::class, 'destroySlot']);
    Route::patch('/appointments/{appointment}', [CenterManagementController::class, 'updateAppointment']);
});

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->noContent();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'role:super_admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'summary']);
        Route::get('/filter-options', [AdminDashboardController::class, 'filterOptions']);
        Route::apiResource('users', AdminUserController::class)->only(['index', 'store', 'show']);
        
        Route::apiResource('appointments', AppointmentController::class)->only(['index', 'show', 'update']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'show']);
        Route::apiResource('appointment-slots', AppointmentSlotController::class);
        Route::apiResource('medical-devices', MedicalDeviceController::class);
        Route::apiResource('medical-procedures', MedicalProcedureController::class);
        Route::apiResource('medical-centers', MedicalCenterController::class);
    });



Route::middleware(['auth:sanctum', 'role:super_admin'])
    ->apiResource('admin/patients', PatientController::class)->only(['index', 'show', 'update']);
