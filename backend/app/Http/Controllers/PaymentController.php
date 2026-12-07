<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['pending', 'successful', 'failed', 'refunded'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
            'payment_method' => ['sometimes', 'string', 'max:255'],
        ]);

        return Payment::query()
            ->with([
                'appointment:id,patient_id,appointment_slot_id,medical_procedure_id,status',
                'appointment.patient:id,user_id,national_number',
                'appointment.patient.user:id,name,email',
                'appointment.procedure:id,name',
                'appointment.slot:id,center_device_id,starts_at,ends_at',
                'appointment.slot.centerDevice:id,medical_center_id,medical_device_id',
                'appointment.slot.centerDevice.medicalCenter:id,name',
            ])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['payment_method'] ?? null, fn ($query, string $method) => $query->where('payment_method', $method))
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->whereHas('appointment.slot.centerDevice', fn ($devices) => $devices->where('medical_center_id', $centerId)))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('transaction_reference', 'like', "%{$search}%")
                        ->orWhere('payment_method', 'like', "%{$search}%")
                        ->orWhereHas('appointment.patient.user', fn ($users) => $users->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.patient', fn ($patients) => $patients->where('national_number', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15);
    }

    public function show(Payment $payment): JsonResponse
    {
        return response()->json(['data' => $payment->load([
            'appointment.patient.user',
            'appointment.procedure',
            'appointment.slot.centerDevice.medicalCenter',
        ])]);
    }
}
