<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\CenterDevice;
use App\Models\CenterAdmin;
use App\Models\CenterProcedure;
use App\Models\MedicalCenter;
use App\Models\MedicalDevice;
use App\Models\MedicalProcedure;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ProcedureDevice;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminDashboardDemoSeeder extends Seeder
{
    private const RECORDS = 320;

    public function run(): void
    {
        $this->call(MedicalCenterSeeder::class);

        $centers = MedicalCenter::query()->orderBy('id')->get();
        $this->seedCenterManagers($centers);

        if (User::where('email', 'like', 'demo.patient.%@example.test')->count() >= self::RECORDS) {
            return;
        }
        $appointmentStatuses = ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'];
        $paymentStatuses = ['successful', 'pending', 'failed', 'refunded'];
        $deviceStatuses = ['available', 'available', 'available', 'maintenance', 'unavailable'];
        $firstNames = ['ليان', 'عمر', 'نور', 'سارة', 'يزن', 'جنى', 'آدم', 'ريم', 'حمزة', 'تالا'];
        $lastNames = ['الخطيب', 'العمري', 'الحسن', 'الزواهرة', 'التميمي', 'العبادي', 'النعيمي', 'الرفاعي'];
        $cities = ['عمّان', 'إربد', 'الزرقاء', 'العقبة', 'السلط', 'مادبا'];

        for ($number = 1; $number <= self::RECORDS; $number++) {
            $label = sprintf('%03d', $number);
            $center = $centers[($number - 1) % $centers->count()];

            $user = User::updateOrCreate(
                ['email' => "demo.patient.{$label}@example.test"],
                [
                    'name' => $firstNames[($number - 1) % count($firstNames)].' '.$lastNames[($number - 1) % count($lastNames)],
                    'password' => 'DemoPatient123!',
                    'role' => 'patient',
                ],
            );

            $patient = Patient::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'national_number' => "DEMO-{$label}",
                    'date_of_birth' => fake()->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
                    'sex' => fake()->randomElement(['male', 'female']),
                    'address' => $cities[($number - 1) % count($cities)].'، شارع العيادات، مبنى '.(10 + $number % 90),
                ],
            );

            $device = MedicalDevice::updateOrCreate(
                ['name' => "جهاز طبي تجريبي {$label}"],
                [
                    'type' => fake()->randomElement(['تصوير', 'تشخيص', 'مختبر', 'مراقبة']),
                    'description' => 'جهاز طبي لتقديم خدمات الفحص والتشخيص للمرضى.',
                    'preparation_instructions' => 'يرجى اتباع تعليمات الطاقم الطبي قبل الفحص.',
                ],
            );

            $procedure = MedicalProcedure::updateOrCreate(
                ['name' => "إجراء طبي تجريبي {$label}"],
                [
                    'description' => 'إجراء طبي تجريبي ضمن خدمات المركز للمرضى.',
                    'preparation_instructions' => 'يرجى مراجعة المركز لمعرفة تعليمات التحضير.',
                ],
            );

            $centerDevice = CenterDevice::firstOrCreate(
                ['medical_center_id' => $center->id, 'medical_device_id' => $device->id],
                [
                    'status' => $deviceStatuses[($number - 1) % count($deviceStatuses)],
                    'notes' => fake()->optional()->sentence(),
                ],
            );

            CenterProcedure::firstOrCreate([
                'medical_center_id' => $center->id,
                'medical_procedure_id' => $procedure->id,
            ]);

            ProcedureDevice::firstOrCreate([
                'medical_procedure_id' => $procedure->id,
                'medical_device_id' => $device->id,
            ]);

            $dayOffset = $number % 7 === 0 ? $number % 21 : -($number % 30);
            $startsAt = now()->startOfDay()->addDays($dayOffset)->setTime(8 + ($number % 9), ($number % 2) * 30);
            $endsAt = $startsAt->copy()->addHour();
            $appointmentStatus = $appointmentStatuses[($number - 1) % count($appointmentStatuses)];
            $slotStatus = in_array($appointmentStatus, ['pending', 'confirmed', 'completed'], true) ? 'booked' : 'available';

            $slot = AppointmentSlot::firstOrCreate(
                ['center_device_id' => $centerDevice->id, 'starts_at' => $startsAt],
                ['ends_at' => $endsAt, 'status' => $slotStatus],
            );

            $createdAt = now()->subDays($number % 45)->setTime(10 + ($number % 8), 0);
            $appointment = Appointment::firstOrCreate(
                [
                    'patient_id' => $patient->id,
                    'appointment_slot_id' => $slot->id,
                    'medical_procedure_id' => $procedure->id,
                ],
                [
                    'status' => $appointmentStatus,
                    'notes' => fake()->optional()->sentence(),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );

            $transactionReference = "DEMO-TXN-{$label}";
            Payment::firstOrCreate(
                ['transaction_reference' => $transactionReference],
                [
                    'appointment_id' => $appointment->id,
                    'amount' => fake()->randomFloat(2, 15, 350),
                    'currency' => 'JOD',
                    'payment_method' => fake()->randomElement(['cash', 'card', 'online']),
                    'status' => $paymentStatuses[($number - 1) % count($paymentStatuses)],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );
        }
    }

    private function seedCenterManagers($centers): void
    {
        foreach ([
            ['name' => 'مدير مركز عمّان التجريبي', 'email' => 'demo.center.manager.001@example.test'],
            ['name' => 'مدير مركز إربد التجريبي', 'email' => 'demo.center.manager.002@example.test'],
        ] as $index => $manager) {
            $user = User::updateOrCreate(
                ['email' => $manager['email']],
                ['name' => $manager['name'], 'password' => 'DemoManager123!', 'role' => 'admin'],
            );

            CenterAdmin::firstOrCreate([
                'user_id' => $user->id,
                'medical_center_id' => $centers[$index]->id,
            ]);
        }
    }
}
