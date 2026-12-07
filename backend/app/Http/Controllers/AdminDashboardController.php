<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\CenterDevice;
use App\Models\MedicalCenter;
use App\Models\MedicalDevice;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard');
    }

    public function filterOptions(): JsonResponse
    {
        return response()->json(['data' => [
            'centers' => MedicalCenter::query()->orderBy('name')->get(['id', 'name']),
            'cities' => MedicalCenter::query()->whereNotNull('city')->where('city', '<>', '')->distinct()->orderBy('city')->pluck('city'),
            'device_types' => MedicalDevice::query()->whereNotNull('type')->where('type', '<>', '')->distinct()->orderBy('type')->pluck('type'),
            'payment_methods' => Payment::query()->whereNotNull('payment_method')->where('payment_method', '<>', '')->distinct()->orderBy('payment_method')->pluck('payment_method'),
        ]]);
    }

    public function summary(): JsonResponse
    {
        $statistics = [
            'centers' => MedicalCenter::count(),
            'patients' => Patient::count(),
            'devices' => MedicalDevice::count(),
            'payments' => Payment::count(),
            'todayAppointments' => Appointment::whereHas('slot', fn ($query) => $query->whereDate('starts_at', today()))->count(),
            'pendingAppointments' => Appointment::where('status', 'pending')->count(),
        ];

        $recentAppointments = Appointment::query()
            ->with([
                'patient.user:id,name',
                'procedure:id,name',
                'slot:id,center_device_id,starts_at',
                'slot.centerDevice:id,medical_center_id,medical_device_id',
                'slot.centerDevice.medicalCenter:id,name',
            ])
            ->latest()
            ->limit(8)
            ->get();

        $paymentTotals = Payment::query()
            ->where('status', 'successful')
            ->whereDate('created_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $paymentsByDay = collect(range(6, 0))->map(function (int $daysAgo) use ($paymentTotals): array {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'amount' => (float) ($paymentTotals[$date->toDateString()] ?? 0),
            ];
        });

        $deviceStatuses = CenterDevice::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentPayments = Payment::query()
            ->with(['appointment.patient.user:id,name', 'appointment.procedure:id,name'])
            ->latest()
            ->limit(6)
            ->get();

        return response()->json([
            'data' => [
                'statistics' => $statistics,
                'recent_appointments' => $recentAppointments,
                'recent_payments' => $recentPayments,
                'payments_by_day' => $paymentsByDay,
                'device_statuses' => [
                    'available' => (int) ($deviceStatuses['available'] ?? 0),
                    'maintenance' => (int) ($deviceStatuses['maintenance'] ?? 0),
                    'unavailable' => (int) ($deviceStatuses['unavailable'] ?? 0),
                ],
            ],
        ]);
    }
}
