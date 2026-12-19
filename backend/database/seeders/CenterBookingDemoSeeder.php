<?php

namespace Database\Seeders;

use App\Models\AppointmentSlot;
use App\Models\CenterDevice;
use App\Models\CenterProcedure;
use App\Models\MedicalCenter;
use App\Models\MedicalProcedure;
use App\Models\ProcedureDevice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeds an explicitly illustrative booking schedule for the local Stripe test flow.
 * These sample times and prices are not confirmed availability or pricing from the center.
 */
class CenterBookingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $center = MedicalCenter::query()
            ->where('name', 'المركز الوطني الاستشاري للأشعة')
            ->firstOrFail();

        $centerDevice = CenterDevice::query()
            ->where('medical_center_id', $center->id)
            ->whereHas('medicalDevice', fn ($query) => $query->where('type', 'Radiology'))
            ->firstOrFail();

        $procedure = MedicalProcedure::query()->firstOrCreate(
            ['name' => 'MRI Scan'],
            [
                'description' => 'Sample MRI scan type for the local booking and Stripe test flow.',
                'preparation_instructions' => 'Demo data only. Confirm the scan type and preparation with the center.',
            ],
        );

        CenterProcedure::query()->updateOrCreate(
            ['medical_center_id' => $center->id, 'medical_procedure_id' => $procedure->id],
            ['full_price' => '50.000', 'deposit_percentage' => '20.00'],
        );

        ProcedureDevice::query()->firstOrCreate([
            'medical_device_id' => $centerDevice->medical_device_id,
            'medical_procedure_id' => $procedure->id,
        ]);

        $centerDevice->update([
            'status' => 'available',
            'notes' => 'DEMO ONLY: sample online availability for local Stripe test flow; not confirmed by the center.',
        ]);

        $createdDays = 0;
        $day = now()->startOfDay()->addDay();
        while ($createdDays < 5) {
            // Jordan's usual weekend is Friday and Saturday.
            if (! in_array($day->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY], true)) {
                foreach ([9, 11, 13] as $hour) {
                    $startsAt = $day->copy()->setTime($hour, 0);
                    AppointmentSlot::query()->firstOrCreate(
                        ['center_device_id' => $centerDevice->id, 'starts_at' => $startsAt],
                        [
                            'ends_at' => $startsAt->copy()->addHour(),
                            'status' => 'available',
                        ],
                    );
                }
                $createdDays++;
            }

            $day->addDay();
        }

        $this->command?->info('Seeded five illustrative MRI appointment days (three times per day) for the local Stripe test flow. These are not real center availability.');
    }
}
