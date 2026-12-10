<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\CenterDevice;
use App\Models\MedicalCenter;
use App\Models\MedicalProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicSiteController extends Controller
{
    public function findScans(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'procedure_id' => ['sometimes', 'nullable', 'integer', 'exists:medical_procedures,id'],
            'center_id' => ['sometimes', 'nullable', 'integer', 'exists:medical_centers,id'],
        ]);

        $results = CenterDevice::query()
            ->with([
                'medicalCenter:id,name,city,address,phone,email,latitude,longitude',
                'medicalDevice:id,name,type,description,preparation_instructions',
                'medicalDevice.procedures:id,name',
                'appointmentSlots' => fn ($slots) => $slots->where('status', 'available')->where('starts_at', '>', now())->orderBy('starts_at'),
            ])
            ->where('status', 'available')
            ->whereHas('appointmentSlots', fn ($slots) => $slots->where('status', 'available')->where('starts_at', '>', now()))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(function ($query) use ($search) {
                $query->whereHas('medicalDevice', fn ($devices) => $devices
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('procedures', fn ($procedures) => $procedures->where('name', 'like', "%{$search}%")))
                    ->orWhereHas('medicalCenter', fn ($centers) => $centers
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%"));
            }))
            ->when($filters['city'] ?? null, fn ($query, string $city) => $query->whereHas('medicalCenter', fn ($centers) => $centers->where('city', $city)))
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->where('medical_center_id', $centerId))
            ->when($filters['procedure_id'] ?? null, fn ($query, int $procedureId) => $query
                ->whereHas('medicalDevice.procedures', fn ($procedures) => $procedures->whereKey($procedureId))
                ->whereHas('medicalCenter.procedures', fn ($procedures) => $procedures->whereKey($procedureId)))
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $cities = MedicalCenter::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city');
        $procedures = MedicalProcedure::query()->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'data' => $results->getCollection()->map(fn (CenterDevice $result) => [
                'id' => $result->id,
                'medical_center' => [
                    'id' => $result->medicalCenter->id,
                    'name' => $result->medicalCenter->name,
                    'city' => $result->medicalCenter->city,
                    'address' => $result->medicalCenter->address,
                ],
                'medical_device' => [
                    'name' => $result->medicalDevice->name,
                    'type' => $result->medicalDevice->type,
                    'description' => $result->medicalDevice->description,
                    'preparation_instructions' => $result->medicalDevice->preparation_instructions,
                ],
            ]),
            'current_page' => $results->currentPage(),
            'last_page' => $results->lastPage(),
            'total' => $results->total(),
            'cities' => $cities,
            'procedures' => $procedures,
            'filters' => $filters,
        ]);
    }

    public function centers(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'procedure_id' => ['sometimes', 'nullable', 'integer', 'exists:medical_procedures,id'],
            'availability' => ['sometimes', 'nullable', 'in:available,any'],
        ]);

        $centers = MedicalCenter::query()
            ->with(['procedures:id,name'])
            ->withCount([
                'centerDevices as available_devices_count' => fn ($devices) => $devices->where('status', 'available'),
                'centerDevices as available_slots_count' => fn ($devices) => $devices->where('status', 'available')
                    ->whereHas('appointmentSlots', fn ($slots) => $slots->where('status', 'available')->where('starts_at', '>', now())),
            ])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhereHas('procedures', fn ($procedures) => $procedures->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['city'] ?? null, fn ($query, string $city) => $query->where('city', $city))
            ->when($filters['procedure_id'] ?? null, fn ($query, int $procedureId) => $query->whereHas('procedures', fn ($procedures) => $procedures->whereKey($procedureId)))
            ->when(($filters['availability'] ?? null) === 'available', fn ($query) => $query->whereHas('centerDevices', fn ($devices) => $devices
                ->where('status', 'available')
                ->whereHas('appointmentSlots', fn ($slots) => $slots->where('status', 'available')->where('starts_at', '>', now()))))
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        $cities = MedicalCenter::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city');
        $procedures = MedicalProcedure::query()->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'data' => $centers->getCollection()->map(fn (MedicalCenter $center) => [
                'id' => $center->id,
                'name' => $center->name,
                'city' => $center->city,
                'address' => $center->address,
                'phone' => $center->phone,
                'procedures' => $center->procedures->map(fn (MedicalProcedure $procedure) => [
                    'id' => $procedure->id,
                    'name' => $procedure->name,
                ]),
                'available_devices_count' => $center->available_devices_count,
                'available_slots_count' => $center->available_slots_count,
            ]),
            'current_page' => $centers->currentPage(),
            'last_page' => $centers->lastPage(),
            'total' => $centers->total(),
            'cities' => $cities,
            'procedures' => $procedures,
            'filters' => $filters,
        ]);
    }

    public function compare(Request $request): JsonResponse
    {
        $selectedIds = collect((array) $request->query('centers', []))
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->unique()
            ->take(3)
            ->values();

        $centerQuery = MedicalCenter::query()
            ->with(['procedures:id,name'])
            ->withCount([
                'centerDevices as available_devices_count' => fn ($devices) => $devices->where('status', 'available'),
                'centerDevices as available_slots_count' => fn ($devices) => $devices->where('status', 'available')
                    ->whereHas('appointmentSlots', fn ($slots) => $slots->where('status', 'available')->where('starts_at', '>', now())),
            ]);

        $centers = ($selectedIds->isEmpty()
            ? $centerQuery->orderBy('name')->limit(3)->get()
            : $centerQuery->whereIn('id', $selectedIds)->get())->values();

        $allCenters = MedicalCenter::query()->orderBy('name')->get(['id', 'name']);
        $procedures = MedicalProcedure::query()->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'centers' => $centers->map(fn (MedicalCenter $center) => [
                'id' => $center->id,
                'name' => $center->name,
                'city' => $center->city,
                'address' => $center->address,
                'phone' => $center->phone,
                'procedures' => $center->procedures->map(fn (MedicalProcedure $procedure) => $procedure->name),
                'available_devices_count' => $center->available_devices_count,
                'available_slots_count' => $center->available_slots_count,
            ]),
            'all_centers' => $allCenters,
            'procedures' => $procedures,
        ]);
    }

    public function deviceInfo(CenterDevice $centerDevice, Request $request): JsonResponse
    {
        $centerDevice->load([
            'medicalCenter:id,name,city,address,phone,email',
            'medicalCenter.procedures:id,name',
            'medicalDevice:id,name,type,description,preparation_instructions',
            'medicalDevice.procedures:id,name',
        ]);

        $procedures = $centerDevice->medicalDevice->procedures
            ->whereIn('id', $centerDevice->medicalCenter->procedures->pluck('id'))
            ->values();

        $slots = $centerDevice->status === 'available'
            ? AppointmentSlot::query()->where('center_device_id', $centerDevice->id)
                ->where('status', 'available')->where('starts_at', '>', now())->orderBy('starts_at')->get()
            : collect();

        $selectedProcedureId = $request->integer('procedure_id') ?: $procedures->first()?->id;

        return response()->json([
            'center_device' => [
                'id' => $centerDevice->id,
                'status' => $centerDevice->status,
                'medical_center' => [
                    'name' => $centerDevice->medicalCenter->name,
                    'city' => $centerDevice->medicalCenter->city,
                    'address' => $centerDevice->medicalCenter->address,
                    'phone' => $centerDevice->medicalCenter->phone,
                ],
                'medical_device' => [
                    'name' => $centerDevice->medicalDevice->name,
                    'type' => $centerDevice->medicalDevice->type,
                    'description' => $centerDevice->medicalDevice->description,
                    'preparation_instructions' => $centerDevice->medicalDevice->preparation_instructions,
                ],
            ],
            'procedures' => $procedures->map(fn (MedicalProcedure $procedure) => [
                'id' => $procedure->id,
                'name' => $procedure->name,
            ]),
            'slots' => $slots            ->map(fn ($slot) => [
                'id' => $slot->id,
                'starts_at' => $slot->starts_at->toISOString(),
            ]),
            'selected_procedure_id' => $selectedProcedureId,
        ]);
    }

    public function prescription(Request $request): JsonResponse
    {
        $user = $request->user();
        $prescriptions = $user?->role === 'patient'
            ? $user->patient?->prescriptions()->latest()->limit(5)->get() ?? collect()
            : collect();

        return response()->json([
            'prescriptions' => $prescriptions->map(fn ($prescription) => [
                'id' => $prescription->id,
                'created_at' => $prescription->created_at->toDateString(),
                'ai_result' => $prescription->ai_result,
                'analysis_status' => $prescription->analysis_status,
            ]),
        ]);
    }
}
