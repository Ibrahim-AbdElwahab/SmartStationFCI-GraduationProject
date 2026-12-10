<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Happy-path workflow across all four roles. Requires PostgreSQL + PostGIS (see phpunit.xml).
 */
class SmartStationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_full_smart_station_backend_workflow(): void
    {
        // 1. Auth: Register
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'New Driver Test',
            'email'     => 'newdriver@smartstation.eg',
            'phone'     => '01099999999',
            'password'  => 'password123',
            'role'      => 'Driver',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $driver = User::where('email', 'driver@smartstation.eg')->first();
        $operator = User::where('email', 'operator@smartstation.eg')->first();
        $investor = User::where('email', 'investor@smartstation.eg')->first();
        $admin = User::where('email', 'admin@smartstation.eg')->first();

        // 2. Public PostGIS spatial search (Zagazig University area)
        $searchRes = $this->getJson('/api/v1/stations?lat=30.5906&lng=31.4737&radius=10');
        $searchRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 2);

        $verifiedStationId = $searchRes->json('data.0.station_id');

        // 3. Operator creates a station (Pending) and the admin verifies it
        $createStationRes = $this->actingAs($operator)->postJson('/api/v1/stations', [
            'name'             => 'Zagazig East Hub',
            'station_type'     => 'EV',
            'address'          => 'East Axis, Zagazig',
            'latitude'         => 30.5950,
            'longitude'        => 31.5200,
            'supports_booking' => true,
            'queue_capacity'   => 4,
            'units'            => [
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'Type2', 'power_kw_or_pressure_bar' => 50],
            ],
        ]);
        $createStationRes->assertStatus(201)->assertJsonPath('data.verification_status', 'Pending');
        $newStationId = $createStationRes->json('data.station_id');

        $this->actingAs($driver)
            ->patchJson("/api/v1/admin/stations/{$newStationId}/verify", ['verification_status' => 'Verified'])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/stations/{$newStationId}/verify", ['verification_status' => 'Verified'])
            ->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'Verified');

        // 4. Operator reports live queue status
        $this->actingAs($operator)
            ->postJson("/api/v1/stations/{$verifiedStationId}/queue-status", [
                'queue_category'      => 'Medium',
                'estimated_wait_mins' => 10,
            ])->assertStatus(201);

        // 5. Driver books, operator checks the driver in
        $bookingRes = $this->actingAs($driver)->postJson('/api/v1/bookings', [
            'station_id'   => $verifiedStationId,
            'booking_mode' => 'queue_token',
        ]);
        $bookingRes->assertStatus(201)->assertJsonPath('data.status', 'Confirmed');
        $bookingId = $bookingRes->json('data.booking_id');

        $this->actingAs($operator)
            ->patchJson("/api/v1/bookings/{$bookingId}/status", ['status' => 'Checked_In'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'Checked_In');

        // 6. Driver leaves feedback, operator answers
        $feedbackRes = $this->actingAs($driver)->postJson('/api/v1/feedbacks', [
            'station_id'   => $verifiedStationId,
            'category'     => 'Rating',
            'rating'       => 5,
            'comment_text' => 'Fast and reliable charging.',
        ]);
        $feedbackRes->assertStatus(201);

        $this->actingAs($operator)
            ->postJson('/api/v1/feedbacks/' . $feedbackRes->json('data.feedback_id') . '/respond', [
                'response_text' => 'Thank you for visiting!',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.ticket_status', 'Resolved');

        // 7. Investor reads GIS data and analytics, admin adds a site
        $this->actingAs($investor)->getJson('/api/v1/gis-sites')->assertStatus(200);
        $this->actingAs($investor)->getJson('/api/v1/analytics/summary')->assertStatus(200);

        $this->actingAs($admin)->postJson('/api/v1/admin/gis-sites', [
            'site_name'             => 'Zagazig-Site-Extra',
            'latitude'              => 30.5700,
            'longitude'             => 31.5000,
            'ahp_suitability_score' => 4.1,
            'analysis_date'         => '2026-11-26',
        ])->assertStatus(201);
    }
}
