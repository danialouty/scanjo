<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentSlotController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\MedicalCenterController;
use App\Http\Controllers\MedicalDeviceController;
use App\Http\Controllers\MedicalProcedureController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'role:admin,super_admin'])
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



    Route::apiResource('admin/patients', PatientController::class)->only(['index', 'show', 'update']);
