<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'rejected', 'cancelled', 'completed'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
        ]);

        $query = Appointment::query()
            ->with([
                'patient:id,user_id',
                'patient.user:id,name',
                'procedure:id,name',
                'slot:id,center_device_id,starts_at,ends_at,status',
                'slot.centerDevice:id,medical_center_id,medical_device_id',
                'slot.centerDevice.medicalCenter:id,name',
                'slot.centerDevice.medicalDevice:id,name',
                'payments:id,appointment_id,amount,currency,status',
            ])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status));

        $this->scopeCenterAdmin($request, $query);

        return $query
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('patient.user', fn ($users) => $users->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('patient', fn ($patients) => $patients->where('national_number', 'like', "%{$search}%"))
                        ->orWhereHas('patient.user', fn ($users) => $users->where('email', 'like', "%{$search}%"))
                        ->orWhereHas('procedure', fn ($procedures) => $procedures->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('slot.centerDevice.medicalCenter', fn ($centers) => $centers->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->whereHas('slot.centerDevice', fn ($devices) => $devices->where('medical_center_id', $centerId)))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereHas('slot', fn ($slots) => $slots->whereDate('starts_at', '>=', $date)))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereHas('slot', fn ($slots) => $slots->whereDate('starts_at', '<=', $date)))
            ->latest()
            ->paginate(15);
    }

    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeCenterAdmin($request, $appointment);

        return response()->json(['data' => $appointment->load([
            'patient.user:id,name',
            'procedure',
            'slot.centerDevice.medicalCenter',
            'slot.centerDevice.medicalDevice',
            'payments',
        ])]);
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeCenterAdmin($request, $appointment);
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'rejected', 'cancelled', 'completed'])],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if ($request->user()->role !== 'super_admin') {
            abort_unless(! isset($data['status']) || $data['status'] === 'confirmed', 403, 'Use the center portal to decline a paid booking and refund its deposit.');
        }

        DB::transaction(function () use ($appointment, $data) {
            if (isset($data['status']) && $data['status'] === 'confirmed') {
                abort_unless($appointment->payments()->where('status', 'successful')->exists(), 409, 'لا يمكن تأكيد الموعد قبل نجاح دفع العربون.');

                $hasAnotherActiveAppointment = Appointment::query()
                    ->where('appointment_slot_id', $appointment->appointment_slot_id)
                    ->whereKeyNot($appointment->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->exists();

                if ($hasAnotherActiveAppointment || $appointment->slot()->where('status', 'blocked')->exists()) {
                    abort(409, 'This time slot is blocked or already has another active appointment.');
                }
            }

            $appointment->update($data);

            if (isset($data['status'])) {
                if (in_array($data['status'], ['pending', 'confirmed'], true)) {
                    $appointment->slot()->update(['status' => 'booked']);
                } elseif (in_array($data['status'], ['rejected', 'cancelled'], true)) {
                    $anotherActiveAppointment = Appointment::query()
                        ->where('appointment_slot_id', $appointment->appointment_slot_id)
                        ->whereKeyNot($appointment->id)
                        ->whereIn('status', ['pending', 'confirmed'])
                        ->exists();

                    if (! $anotherActiveAppointment) {
                        $appointment->slot()->update(['status' => 'available']);
                    }
                }
            }
        });

        return response()->json(['data' => $appointment->fresh()->load(['patient.user', 'procedure', 'slot.centerDevice.medicalCenter'])]);
    }

    private function scopeCenterAdmin(Request $request, $query): void
    {
        if ($request->user()->role === 'super_admin') return;
        $centerIds = $request->user()->managedMedicalCenters()->pluck('medical_centers.id');
        abort_if($centerIds->isEmpty(), 403, 'No medical center is assigned to this account.');
        $query->whereHas('slot.centerDevice', fn ($devices) => $devices->whereIn('medical_center_id', $centerIds));
    }

    private function authorizeCenterAdmin(Request $request, Appointment $appointment): void
    {
        if ($request->user()->role === 'super_admin') return;
        $appointment->loadMissing('slot.centerDevice');
        $centerId = $appointment->slot?->centerDevice?->medical_center_id;
        abort_unless($centerId && $request->user()->managedMedicalCenters()->whereKey($centerId)->exists(), 403);
    }
}
