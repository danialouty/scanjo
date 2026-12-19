<?php

namespace Tests\Feature;

use App\Models\MedicalCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleImagingPlacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_places_search_uses_only_the_saved_city_and_links_exact_place_ids(): void
    {
        config(['services.google_places.enabled' => true, 'services.google_places.key' => 'fake-key']);
        $patient = User::factory()->create(['role' => 'patient']);
        $patient->patient()->create(['national_number' => '0000000000', 'address' => 'عمّان، خلدا، مبنى 100']);
        $linked = MedicalCenter::create([
            'name' => 'Center', 'city' => 'Amman', 'address' => 'Test', 'google_place_id' => 'linked',
        ]);
        Http::fake(['places.googleapis.com/*' => Http::response(['places' => [
            $this->place('linked', 'Amman'),
            $this->place('external', 'عمّان'),
            $this->place('wrong-city', 'Irbid'),
            $this->place('wrong-country', 'Amman', 'US'),
            $this->place('governorate-only', 'Amman', type: 'administrative_area_level_1'),
            $this->place('closed', 'Amman', status: 'CLOSED_PERMANENTLY'),
            $this->place('unrelated', 'Amman', name: 'Test Grocery'),
        ]])]);

        $this->getJson('/api/patient/imaging-places')->assertUnauthorized();
        $this->actingAs($patient)->getJson('/api/patient/imaging-places?language=ar&city=Irbid')
            ->assertOk()->assertJsonPath('status', 'ok')->assertJsonCount(2, 'places')
            ->assertJsonPath('places.0.center_id', $linked->id)
            ->assertJsonPath('places.1.center_id', null)
            ->assertJsonMissingPath('places.0.price');

        Http::assertSent(fn ($request) => $request->url() === 'https://places.googleapis.com/v1/places:searchText'
            && $request->hasHeader('X-Goog-Api-Key', 'fake-key')
            && $request['textQuery'] === 'مراكز التصوير الطبي والأشعة في عمّان، الأردن'
            && $request['languageCode'] === 'ar');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('medical_centers', 1);
    }

    public function test_search_skips_google_without_a_key_or_unambiguous_saved_city(): void
    {
        Http::fake();
        config(['services.google_places.key' => null]);
        $patient = User::factory()->create(['role' => 'patient']);
        $patient->patient()->create(['national_number' => '0000000000', 'address' => 'Amman or Irbid']);
        $this->actingAs($patient)->getJson('/api/patient/imaging-places')
            ->assertOk()->assertJsonPath('status', 'disabled');
        config(['services.google_places.enabled' => true, 'services.google_places.key' => 'fake-key']);
        $this->getJson('/api/patient/imaging-places')
            ->assertOk()->assertJsonPath('status', 'unknown_city')->assertJsonCount(0, 'places');
        Http::assertNothingSent();
    }

    private function place(string $id, string $city, string $country = 'JO', string $type = 'locality', string $status = 'OPERATIONAL', string $name = 'Imaging Center'): array
    {
        return [
            'id' => $id,
            'displayName' => ['text' => $name],
            'businessStatus' => $status,
            'addressComponents' => [
                ['types' => [$type], 'longText' => $city],
                ['types' => ['country'], 'shortText' => $country],
            ],
        ];
    }
}
