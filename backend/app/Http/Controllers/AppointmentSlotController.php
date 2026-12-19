<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentSlotController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['available', 'booked', 'blocked'])],
            'center_device_id' => ['sometimes', 'integer', 'exists:center_devices,id'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
        ]);

        $query = AppointmentSlot::query()
            ->with([
                'centerDevice.medicalCenter:id,name',
                'centerDevice.medicalDevice:id,name,type',
                'appointments.patient.user:id,name',
                'appointments.procedure:id,name',
            ])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status));

        $this->scopeCenterAdmin($request, $query);

        return $query
            ->when($filters['center_device_id'] ?? null, fn ($query, int $id) => $query->where('center_device_id', $id))
            ->when($filters['center_id'] ?? null, fn ($query, int $id) => $query->whereHas('centerDevice', fn ($devices) => $devices->where('medical_center_id', $id)))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->whereHas('centerDevice', fn ($devices) => $devices
                ->whereHas('medicalCenter', fn ($centers) => $centers->where('name', 'like', "%{$search}%"))
                ->orWhereHas('medicalDevice', fn ($medicalDevices) => $medicalDevices->where('name', 'like', "%{$search}%"))))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('starts_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('starts_at', '<=', $date))
            ->orderBy('starts_at')
            ->paginate(15);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'center_device_id' => ['required', 'integer', 'exists:center_devices,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['sometimes', Rule::in(['available', 'booked', 'blocked'])],
        ]);

        $centerDevice = \App\Models\CenterDevice::query()->findOrFail($data['center_device_id']);
        abort_unless($this->canManageCenter($request, $centerDevice->medical_center_id), 403);

        if ($this->hasOverlap($data['center_device_id'], $data['starts_at'], $data['ends_at'])) {
            return response()->json(['message' => 'This device already has an overlapping appointment slot.'], 409);
        }

        return response()->json(['data' => AppointmentSlot::create($data)->load('centerDevice.medicalCenter', 'centerDevice.medicalDevice')], 201);
    }

    public function show(Request $request, AppointmentSlot $appointmentSlot): JsonResponse
    {
        $appointmentSlot->loadMissing('centerDevice');
        abort_unless($this->canManageCenter($request, $appointmentSlot->centerDevice->medical_center_id), 403);
        return response()->json(['data' => $appointmentSlot->load([
            'centerDevice.medicalCenter',
            'centerDevice.medicalDevice',
            'appointments.patient.user',
            'appointments.procedure',
        ])]);
    }

    public function update(Request $request, AppointmentSlot $appointmentSlot): JsonResponse
    {
        $appointmentSlot->loadMissing('centerDevice');
        abort_unless($this->canManageCenter($request, $appointmentSlot->centerDevice->medical_center_id), 403);
        $data = $request->validate([
            'center_device_id' => ['sometimes', 'required', 'integer', 'exists:center_devices,id'],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', Rule::in(['available', 'booked', 'blocked'])],
        ]);

        $centerDeviceId = $data['center_device_id'] ?? $appointmentSlot->center_device_id;
        $startsAt = $data['starts_at'] ?? $appointmentSlot->starts_at;
        $endsAt = $data['ends_at'] ?? $appointmentSlot->ends_at;

        if (Carbon::parse($endsAt)->lessThanOrEqualTo(Carbon::parse($startsAt))) {
            throw ValidationException::withMessages(['ends_at' => ['The end time must be after the start time.']]);
        }

        if ($appointmentSlot->appointments()->exists()
            && (isset($data['center_device_id']) || isset($data['starts_at']) || isset($data['ends_at']))) {
            return response()->json(['message' => 'A slot with appointments cannot be moved or rescheduled.'], 409);
        }

        if ($this->hasOverlap($centerDeviceId, $startsAt, $endsAt, $appointmentSlot->id)) {
            return response()->json(['message' => 'This device already has an overlapping appointment slot.'], 409);
        }

        $appointmentSlot->update($data);

        return response()->json(['data' => $appointmentSlot->fresh()->load('centerDevice.medicalCenter', 'centerDevice.medicalDevice')]);
    }

    public function destroy(Request $request, AppointmentSlot $appointmentSlot): Response|JsonResponse
    {
        $appointmentSlot->loadMissing('centerDevice');
        abort_unless($this->canManageCenter($request, $appointmentSlot->centerDevice->medical_center_id), 403);
        if ($appointmentSlot->appointments()->exists()) {
            return response()->json(['message' => 'A slot with appointments cannot be deleted.'], 409);
        }

        $appointmentSlot->delete();

        return response()->noContent();
    }

    private function hasOverlap(int $centerDeviceId, mixed $startsAt, mixed $endsAt, ?int $ignoreId = null): bool
    {
        return AppointmentSlot::query()
            ->where('center_device_id', $centerDeviceId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    private function scopeCenterAdmin(Request $request, $query): void
    {
        if ($request->user()->role === 'super_admin') return;
        $centerIds = $request->user()->managedMedicalCenters()->pluck('medical_centers.id');
        abort_if($centerIds->isEmpty(), 403, 'No medical center is assigned to this account.');
        $query->whereHas('centerDevice', fn ($devices) => $devices->whereIn('medical_center_id', $centerIds));
    }

    private function canManageCenter(Request $request, int $centerId): bool
    {
        return $request->user()->role === 'super_admin'
            || $request->user()->managedMedicalCenters()->whereKey($centerId)->exists();
    }
}
