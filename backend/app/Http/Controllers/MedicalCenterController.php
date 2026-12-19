<?php

namespace App\Http\Controllers;

use App\Models\MedicalCenter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MedicalCenterController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:255'],
        ]);

        $centers = MedicalCenter::query()
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['city'] ?? null, fn ($query, string $city) => $query->where('city', $city))
            ->latest()
            ->paginate(10);

        return response()->json($centers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string'],
            'google_place_id' => ['nullable', 'string', 'max:255', Rule::unique('medical_centers')],
        ]);

        $medicalCenter = MedicalCenter::create($data);

        return response()->json(['data' => $medicalCenter], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(MedicalCenter $medicalCenter): JsonResponse
    {
        return response()->json(['data' => $medicalCenter]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MedicalCenter $medicalCenter): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'city' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'description' => ['sometimes', 'nullable', 'string'],
            'google_place_id' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('medical_centers')->ignore($medicalCenter->id)],
        ]);

        $medicalCenter->update($data);

        return response()->json(['data' => $medicalCenter->refresh()]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MedicalCenter $medicalCenter): Response|JsonResponse
    {
        if ($medicalCenter->centerDevices()->exists()
            || $medicalCenter->centerProcedures()->exists()
            || $medicalCenter->admins()->exists()) {
            return response()->json([
                'message' => 'This center cannot be deleted while devices, procedures, or admins are assigned to it.',
            ], 409);
        }

        $medicalCenter->delete();

        return response()->noContent();
    }
}
