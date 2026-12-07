<?php

namespace App\Http\Controllers;

use App\Models\MedicalDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalDeviceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
            'type' => ['sometimes', 'string', 'max:255'],
        ]);

        return MedicalDevice::query()
            ->with(['centerDevices.medicalCenter:id,name', 'procedureDevices.medicalProcedure:id,name'])
            ->withCount(['centerDevices', 'procedureDevices'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhereHas('centerDevices.medicalCenter', fn ($centers) => $centers->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->whereHas('centerDevices', fn ($links) => $links->where('medical_center_id', $centerId)))
            ->latest()
            ->paginate(15);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'preparation_instructions' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => MedicalDevice::create($data)], 201);
    }

    public function show(MedicalDevice $medicalDevice): JsonResponse
    {
        return response()->json(['data' => $medicalDevice->load(['centerDevices.medicalCenter', 'procedureDevices.medicalProcedure'])]);
    }

    public function update(Request $request, MedicalDevice $medicalDevice): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'preparation_instructions' => ['sometimes', 'nullable', 'string'],
        ]);

        $medicalDevice->update($data);

        return response()->json(['data' => $medicalDevice->fresh()]);
    }

    public function destroy(MedicalDevice $medicalDevice): JsonResponse
    {
        if ($medicalDevice->centerDevices()->exists() || $medicalDevice->procedureDevices()->exists()) {
            return response()->json([
                'message' => 'This device is assigned to a center or procedure and cannot be deleted yet.',
            ], 409);
        }

        $medicalDevice->delete();

        return response()->json([], 204);
    }
}
