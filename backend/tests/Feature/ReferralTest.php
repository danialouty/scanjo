<?php

namespace Tests\Feature;

use App\Models\MedicalCenter;
use App\Models\MedicalDevice;
use App\Models\MedicalProcedure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_patient_options_include_the_signed_in_patients_address(): void
    {
        $user = User::factory()->create(['role' => 'patient']);
        $user->patient()->create(['national_number' => '0000000000', 'address' => 'Amman, Khalda']);
        $local = MedicalCenter::create(['name' => 'Local', 'city' => 'عمّان', 'address' => 'خلدا']);
        MedicalCenter::create(['name' => 'Elsewhere', 'city' => 'إربد', 'address' => 'إربد']);
        $this->getJson('/api/patient/referral-options')->assertUnauthorized();
        $this->actingAs($user);
        $this->getJson('/api/patient/referral-options')->assertOk()->assertJsonPath('address', 'Amman, Khalda')
            ->assertJsonCount(1, 'directory')->assertJsonPath('directory.0.id', $local->id)
            ->assertJsonMissingPath('google_places_enabled');
        $this->getJson('/api/public/referral-options')->assertOk()->assertJsonPath('address', null);
    }

    public function test_options_only_include_matching_active_devices_and_booking_uses_selected_scan(): void
    {
        $user = User::factory()->create(['role' => 'patient']);
        $user->patient()->create(['national_number' => '0000000000', 'address' => 'Amman']);
        $this->actingAs($user);
        $center = MedicalCenter::create(['name' => 'Test', 'city' => 'Amman', 'address' => 'Test']);
        $device = MedicalDevice::create(['name' => 'MRI', 'type' => 'MRI']);
        $unit = $center->centerDevices()->create(['medical_device_id' => $device->id, 'status' => 'available']);
        foreach (['Brain MRI' => 10, 'Knee MRI' => null] as $name => $deposit) {
            $scan = MedicalProcedure::create(compact('name'));
            $center->procedures()->attach($scan, ['full_price' => 50, 'deposit_percentage' => $deposit]);
            $device->procedures()->attach($scan);
            $scanIds[$name] = $scan->id;
        }
        $slot = $unit->appointmentSlots()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2), 'status' => 'available']);
        $this->getJson('/api/patient/referral-options')->assertOk()->assertJsonCount(2, 'centers.0.offers')
            ->assertJsonPath("centers.0.offers.{$scan->id}.device", $unit->id)
            ->assertJsonPath("centers.0.offers.{$scan->id}.next", $slot->starts_at->toISOString())
            ->assertJsonPath("centers.0.offers.{$scan->id}.deposit_amount", null)
            ->assertJsonPath("centers.0.offers.{$scanIds['Brain MRI']}.deposit_amount", 5);
        $this->getJson("/api/public/device-info/{$unit->id}?procedure_id={$scan->id}")
            ->assertOk()->assertJsonPath('selected_procedure_id', $scan->id);
        $unit->update(['status' => 'maintenance']);
        $this->getJson('/api/patient/referral-options')->assertJsonCount(0, 'centers');
    }

    public function test_scan_analysis_upload_endpoint_is_unavailable(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'patient']));
        Http::fake();

        $this->postJson('/api/patient/referral-analysis')->assertNotFound();

        Http::assertNothingSent();
    }
}
