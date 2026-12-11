<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReactAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_routes_serve_the_react_shell(): void
    {
        foreach ([
            '/',
            '/find-scan',
            '/discover-centers',
            '/compare-options',
            '/device-info/1',
            '/understand-prescription',
            '/patient/login',
            '/patient/register',
        ] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('scanjo-react/assets/app.js');
        }
    }

    public function test_public_centers_endpoint_returns_json(): void
    {
        $this->get('/api/public/centers')
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'current_page',
                'last_page',
                'total',
                'cities',
                'procedures',
                'filters',
            ]);
    }

    public function test_public_search_endpoints_accept_empty_filter_values(): void
    {
        $this->get('/api/public/find-scans?search=&city=&procedure_id=&center_id=')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'total']);

        $this->get('/api/public/centers?search=&city=&procedure_id=&availability=any')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'total']);
    }

    public function test_patient_registration_creates_an_account_without_signing_in(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/',
        ])->postJson('/api/patient/register', [
            'name' => 'ScanJO Patient',
            'national_number' => '1234567890',
            'date_of_birth' => '1990-01-01',
            'email' => 'patient@example.test',
            'phone' => '+962700000000',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'patient');

        $this->assertDatabaseHas('users', [
            'email' => 'patient@example.test',
            'role' => 'patient',
        ]);

        $this->assertDatabaseHas('patients', [
            'national_number' => '1234567890',
            'sex' => null,
            'address' => null,
        ]);

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/',
        ])->getJson('/api/user')
            ->assertUnauthorized();
    }
}
