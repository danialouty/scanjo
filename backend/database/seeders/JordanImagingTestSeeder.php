<?php

namespace Database\Seeders;

use App\Models\CenterDevice;
use App\Models\CenterProcedure;
use App\Models\MedicalCenter;
use App\Models\MedicalDevice;
use App\Models\MedicalProcedure;
use App\Models\ProcedureDevice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class JordanImagingTestSeeder extends Seeder
{
    private const GOVERNORATES = [
        'amman' => ['عمّان', 'Amman'], 'irbid' => ['إربد', 'Irbid'],
        'zarqa' => ['الزرقاء', 'Zarqa'], 'balqa' => ['البلقاء', 'Balqa'],
        'madaba' => ['مادبا', 'Madaba'], 'jerash' => ['جرش', 'Jerash'],
        'ajloun' => ['عجلون', 'Ajloun'], 'mafraq' => ['المفرق', 'Mafraq'],
        'karak' => ['الكرك', 'Karak'], 'tafilah' => ['الطفيلة', 'Tafilah'],
        'maan' => ['معان', 'Maan'], 'aqaba' => ['العقبة', 'Aqaba'],
    ];

    private const SCANS = [
        'MRI Scan' => ['MRI scanner', 'MRI', 85],
        'CT Scan' => ['CT scanner', 'CT', 60],
        'X-ray' => ['Digital X-ray equipment', 'X-ray', 18],
        'Ultrasound' => ['Ultrasound equipment', 'Ultrasound', 32],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('The Jordan imaging test directory can only be seeded locally or in testing.');
        }

        DB::transaction(function () {
            $directoryIds = [];
            foreach (self::GOVERNORATES as $code => [$city, $englishCity]) {
                $directoryIds[] = $this->seedCenter($code, $city, $englishCity, false)->id;
                $directoryIds[] = $this->seedCenter($code, $city, $englishCity, true)->id;
            }

            // Keep the old rows available to appointments and staff accounts.
            MedicalCenter::whereNotIn('id', $directoryIds)->update(['listed_in_directory' => false]);
            MedicalCenter::whereIn('id', $directoryIds)->update(['listed_in_directory' => true]);
        });

        $this->command?->info('Listed 24 fictional imaging centers and clinics across 12 governorates.');
    }

    private function seedCenter(string $code, string $city, string $englishCity, bool $clinic): MedicalCenter
    {
        $kind = $clinic ? 'clinic' : 'center';
        $arabicName = $clinic ? "عيادة التصوير في {$city} (اختبار)" : "مركز التصوير في {$city} (اختبار)";
        $englishName = $englishCity.' Imaging '.ucfirst($kind).' (Test)';
        $center = MedicalCenter::updateOrCreate(['email' => "{$code}-{$kind}@imaging.example.test"], [
            'name' => "{$arabicName} | {$englishName}",
            'city' => $city,
            'address' => $clinic ? 'شارع العيادات | Clinic Street' : 'الحي الطبي | Medical District',
            'description' => 'بيانات اختبار فقط | Test data only',
        ]);

        $scans = $clinic ? ['MRI Scan', 'X-ray', 'Ultrasound'] : array_keys(self::SCANS);
        foreach ($scans as $index => $name) {
            [$deviceName, $type, $basePrice] = self::SCANS[$name];
            $scan = MedicalProcedure::firstOrCreate(['name' => $name]);
            $device = MedicalDevice::firstOrCreate(['name' => $deviceName], ['type' => $type]);
            ProcedureDevice::firstOrCreate([
                'medical_procedure_id' => $scan->id,
                'medical_device_id' => $device->id,
            ]);
            CenterProcedure::firstOrCreate([
                'medical_center_id' => $center->id,
                'medical_procedure_id' => $scan->id,
            ], [
                'full_price' => $basePrice + ($clinic ? 0 : 10),
                'deposit_percentage' => $clinic ? 15 : 20,
            ]);
            $unit = CenterDevice::firstOrCreate([
                'medical_center_id' => $center->id,
                'medical_device_id' => $device->id,
            ], ['status' => 'available', 'notes' => 'TEST DATA']);

            for ($day = 1; $day <= 5; $day++) {
                $starts = now('Asia/Amman')->startOfDay()->addDays($day)->setTime(9 + $index + (int) $clinic, 0)->utc();
                $unit->appointmentSlots()->firstOrCreate(['starts_at' => $starts], [
                    'ends_at' => $starts->copy()->addHour(),
                    'status' => 'available',
                ]);
            }
        }

        return $center;
    }
}
