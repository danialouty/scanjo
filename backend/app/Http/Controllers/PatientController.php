<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'sex' => ['sometimes', Rule::in(['male', 'female'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
        ]);

        return Patient::query()
            ->with('user:id,name,email')
            ->when($filters['sex'] ?? null, fn ($query, string $sex) => $query->where('sex', $sex))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('date_of_birth', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('date_of_birth', '<=', $date))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('national_number', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($users) use ($search) {
                            $users->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15);
    }

    public function show(Patient $patient): JsonResponse
    {
        return response()->json(['data' => $patient->load([
            'user:id,name,email',
            'allergies',
            'prescriptions',
            'appointments.procedure',
            'appointments.slot.centerDevice.medicalCenter',
        ])]);
    }

    public function update(Request $request, Patient $patient): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'sex' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $patient->update($data);

        return response()->json(['data' => $patient->fresh()->load('user:id,name,email')]);
    }
}
