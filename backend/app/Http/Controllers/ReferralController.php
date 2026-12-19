<?php

namespace App\Http\Controllers;

use App\Models\CenterDevice;
use App\Models\MedicalCenter;
use App\Models\MedicalProcedure;
use App\Support\JordanImagingCity;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    private function catalog()
    {
        return MedicalProcedure::where('name', 'not like', '%diagnostic radiology%')
            ->where('name', 'not like', '%الأشعة التشخيصية%')
            ->where('name', 'not like', 'إجراء طبي تجريبي %')
            ->orderBy('name')->get(['id', 'name', 'description']);
    }

    public function publicOptions()
    {
        return $this->listOptions(null, false);
    }

    public function options(Request $request)
    {
        return $this->listOptions($request->user()->patient?->address, true);
    }

    private function listOptions(?string $address, bool $patient)
    {
        $city = JordanImagingCity::resolve($address)[1] ?? null;
        $devices = CenterDevice::where('status', 'available')
            ->whereHas('medicalCenter', fn ($query) => $query->inDirectory())
            ->with(['medicalCenter.procedures:id,name', 'medicalDevice.procedures:id,name'])
            ->withMin(['appointmentSlots as next_slot' => fn ($q) => $q
                ->where('status', 'available')->where('starts_at', '>', now())], 'starts_at')
            ->get()->sortBy(fn ($device) => $device->next_slot ?? '9999');

        $centers = $devices->groupBy('medical_center_id')->map(function ($group) {
            $center = $group->first()->medicalCenter;
            $offers = [];
            foreach ($group as $device) {
                foreach ($device->medicalDevice->procedures as $scan) {
                    $price = $center->procedures->firstWhere('id', $scan->id)?->pivot;
                    if (!$price || isset($offers[$scan->id])) continue;
                    $offers[$scan->id] = [
                        'device' => $device->id,
                        'price' => $price->full_price,
                        'deposit_amount' => $price->full_price > 0 && $price->deposit_percentage > 0
                            ? round((float) $price->full_price * (float) $price->deposit_percentage / 100, 3)
                            : null,
                        'next' => $device->next_slot ? \Illuminate\Support\Carbon::parse($device->next_slot)->toISOString() : null,
                    ];
                }
            }
            return $center->only(['id', 'name', 'city', 'address', 'latitude', 'longitude'])
                + ['booking_city' => $this->bookingCity($center), 'offers' => $offers];
        })->values();

        $directory = MedicalCenter::inDirectory()->orderBy('name')->get(['id', 'name', 'city', 'address'])
            ->map(fn (MedicalCenter $center) => $center->toArray() + ['booking_city' => $this->bookingCity($center)]);

        if ($patient) {
            $inHomeCity = fn (array $center) => $city !== null && $center['booking_city'] === $city;
            $centers = $centers->filter($inHomeCity)->values();
            $directory = $directory->filter($inHomeCity)->values();
        }

        return response()->json([
            'centers' => $centers, 'scans' => $this->catalog(),
            'directory' => $directory,
            'address' => $address,
            'home_city' => $city,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function bookingCity(MedicalCenter $center): ?string
    {
        return (JordanImagingCity::resolve($center->city) ?? JordanImagingCity::resolve($center->address))[1] ?? null;
    }
}
