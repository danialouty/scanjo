<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\CenterDevice;
use App\Models\MedicalCenter;
use App\Models\MedicalProcedure;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('public.landing');
    }

    public function findScans(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:255'],
            'procedure_id' => ['sometimes', 'integer', 'exists:medical_procedures,id'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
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

        return view('public.find-scans', [
            'results' => $results,
            'cities' => MedicalCenter::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'procedures' => MedicalProcedure::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function centers(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:255'],
            'procedure_id' => ['sometimes', 'integer', 'exists:medical_procedures,id'],
            'availability' => ['sometimes', 'in:available,any'],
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

        return view('public.centers', [
            'centers' => $centers,
            'cities' => MedicalCenter::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'procedures' => MedicalProcedure::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function compare(Request $request): View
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

        return view('public.compare', [
            'centers' => $centers,
            'allCenters' => MedicalCenter::query()->orderBy('name')->get(['id', 'name']),
            'procedures' => MedicalProcedure::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function deviceInfo(CenterDevice $centerDevice, Request $request): View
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

        return view('public.device-info', [
            'centerDevice' => $centerDevice,
            'procedures' => $procedures,
            'slots' => $slots,
            'selectedProcedureId' => $request->integer('procedure_id') ?: $procedures->first()?->id,
        ]);
    }

    public function prescription(): View
    {
        $prescriptions = auth()->user()?->role === 'patient'
            ? auth()->user()->patient?->prescriptions()->latest()->limit(5)->get() ?? collect()
            : collect();

        return view('public.prescription', compact('prescriptions'));
    }
}
