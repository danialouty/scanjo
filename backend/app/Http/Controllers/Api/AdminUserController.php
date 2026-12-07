<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'center_id' => ['sometimes', 'integer', 'exists:medical_centers,id'],
        ]);

        return User::query()
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->with('managedMedicalCenters:id,name')
            ->where('role', 'admin')
            ->whereHas('managedMedicalCenters')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('managedMedicalCenters', fn ($centers) => $centers->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['center_id'] ?? null, fn ($query, int $centerId) => $query->whereHas('managedMedicalCenters', fn ($centers) => $centers->whereKey($centerId)))
            ->latest()
            ->paginate(15);
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['role' => $request->input('role', 'patient')]);
        $allowedRoles = $request->user()->role === 'super_admin'
            ? ['patient', 'admin', 'super_admin']
            : ['patient'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($allowedRoles)],
            'medical_center_id' => ['required_if:role,admin', 'nullable', 'integer', 'exists:medical_centers,id'],
            'national_number' => ['required_if:role,patient', 'nullable', 'string', 'max:255', 'unique:patients,national_number'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'sex' => ['nullable', Rule::in(['male', 'female'])],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
            ]);

            if ($data['role'] === 'patient') {
                Patient::create([
                    'user_id' => $user->id,
                    'national_number' => $data['national_number'],
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'sex' => $data['sex'] ?? null,
                    'address' => $data['address'] ?? null,
                ]);
            }

            if ($data['role'] === 'admin' && isset($data['medical_center_id'])) {
                $user->managedMedicalCenters()->sync([$data['medical_center_id']]);
            }

            return $user;
        });

        return response()->json(['data' => $user->load(['patient', 'managedMedicalCenters:id,name'])], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->role === 'super_admin' || $user->role === 'patient', 403);

        return response()->json(['data' => $user->load('patient')]);
    }
}
