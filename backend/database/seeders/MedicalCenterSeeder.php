<?php

namespace Database\Seeders;

use App\Models\MedicalCenter;
use Illuminate\Database\Seeder;

class MedicalCenterSeeder extends Seeder
{
    /**
     * Seed 250 repeatable demo centers for dashboard pagination.
     */
    public function run(): void
    {
        $cities = ['عمّان', 'إربد', 'الزرقاء', 'العقبة', 'السلط', 'مادبا', 'جرش', 'الكرك'];

        for ($number = 1; $number <= 250; $number++) {
            MedicalCenter::updateOrCreate(
                ['email' => sprintf('demo-center-%03d@example.test', $number)],
                [
                    'name' => sprintf('مركز طبي تجريبي %03d', $number),
                    'city' => $cities[($number - 1) % count($cities)],
                    'address' => fake()->streetAddress(),
                    'phone' => fake()->numerify('+962 7########'),
                    'latitude' => fake()->latitude(29.2, 33.4),
                    'longitude' => fake()->longitude(34.9, 39.3),
                    'description' => fake()->sentence(),
                ],
            );
        }
    }
}
