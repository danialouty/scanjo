<?php

namespace App\Http\Controllers;

use App\Models\MedicalProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalProcedureController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
        ]);

        return MedicalProcedure::query()
            ->with(['centerProcedures.medicalCenter:id,name', 'procedureDevices.medicalDevice:id,name'])
            ->withCount(['centerProcedures', 'procedureDevices'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('centerProcedures.medicalCenter', fn ($centers) => $centers->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->whereHas('centerProcedures', fn ($links) => $links->where('medical_center_id', $centerId)))
            ->latest()
            ->paginate(15);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'preparation_instructions' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => MedicalProcedure::create($data)], 201);
    }

    public function show(MedicalProcedure $medicalProcedure): JsonResponse
    {
        return response()->json(['data' => $medicalProcedure->load(['centers', 'devices', 'appointments'])]);
    }

    public function update(Request $request, MedicalProcedure $medicalProcedure): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'preparation_instructions' => ['sometimes', 'nullable', 'string'],
        ]);

        $medicalProcedure->update($data);

        return response()->json(['data' => $medicalProcedure->fresh()]);
    }

    public function destroy(MedicalProcedure $medicalProcedure): JsonResponse
    {
        if ($medicalProcedure->centerProcedures()->exists()
            || $medicalProcedure->procedureDevices()->exists()
            || $medicalProcedure->appointments()->exists()) {
            return response()->json([
                'message' => 'This procedure is in use and cannot be deleted yet.',
            ], 409);
        }

        $medicalProcedure->delete();

        return response()->json([], 204);
    }
}
