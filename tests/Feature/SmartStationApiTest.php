<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
        // 1. Auth: Register & Login
        $registerRes = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'New Driver Test',
            'email'     => 'newdriver@smartstation.eg',
            'phone'     => '01099999999',
            'password'  => 'password123',
            'role'      => 'Driver',
        ]);
        $registerRes->assertStatus(201)->assertJsonPath('success', true);

        $driver = User::where('email', 'driver@smartstation.eg')->first();
        $operator = User::where('email', 'operator@smartstation.eg')->first();
        $investor = User::where('email', 'investor@smartstation.eg')->first();
        $admin = User::where('email', 'admin@smartstation.eg')->first();

        // 2. Public PostGIS Spatial Search
        $searchRes = $this->getJson('/api/v1/stations?lat=30.0150&lng=31.7350&radius=10');
        $searchRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 2);

        $verifiedStationId = $searchRes->json('data.0.station_id');

        // 3. Operator creates a new station (Pending) & Admin verifies it
        $createStationRes = $this->actingAs($operator)->postJson('/api/v1/stations', [
            'name'             => 'New Capital East Hub',
            'station_type'     => 'EV',
            'address'          => 'East Axis, NAC',
            'latitude'         => 30.0200,
            'longitude'        => 31.7400,
            'supports_booking' => true,
            'queue_capacity'   => 4,
            'units'            => [
                [
                    'unit_category'            => 'EV_Charger',
                    'connector_or_nozzle_type' => 'Type2',
                    'power_kw_or_pressure_bar' => 50,
                ],
            ],
        ]);
        $createStationRes->assertStatus(201)
            ->assertJsonPath('data.verification_status', 'Pending');

        $newStationId = $createStationRes->json('data.station_id');

        // Security Check: Driver must be blocked (403) from verifying stations
        $this->actingAs($driver)
            ->patchJson("/api/v1/admin/stations/{$newStationId}/verify", ['verification_status' => 'Verified'])
            ->assertStatus(403);

        // Admin approves the station
        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/stations/{$newStationId}/verify", ['verification_status' => 'Verified'])
            ->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'Verified');

        // 4. Operator updates live queue status
        $this->actingAs($operator)
            ->postJson("/api/v1/stations/{$verifiedStationId}/queue-status", [
                'queue_category'      => 'Medium',
                'estimated_wait_mins' => 10,
            ])
            ->assertStatus(201);

        // 5. Driver creates a booking token & Operator checks it in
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

        // 6. Driver submits feedback & Operator responds
        $feedbackRes = $this->actingAs($driver)->postJson('/api/v1/feedbacks', [
            'station_id'   => $verifiedStationId,
            'category'     => 'Rating',
            'rating'       => 5,
            'comment_text' => 'Fast and reliable charging.',
        ]);
        $feedbackRes->assertStatus(201);
        $feedbackId = $feedbackRes->json('data.feedback_id');

        $this->actingAs($operator)
            ->postJson("/api/v1/feedbacks/{$feedbackId}/respond", [
                'response_text' => 'Thank you for visiting!',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.ticket_status', 'Resolved');

        // 7. Investor views GIS sites & Market analytics, Admin adds a GIS site
        $this->actingAs($investor)->getJson('/api/v1/gis-sites')->assertStatus(200);
        $this->actingAs($investor)->getJson('/api/v1/analytics/summary')->assertStatus(200);

        $this->actingAs($admin)->postJson('/api/v1/admin/gis-sites', [
            'site_name'             => 'NAC-Site-03',
            'latitude'              => 30.0250,
            'longitude'             => 31.7500,
            'ahp_suitability_score' => 0.910,
            'analysis_date'         => '2026-11-26',
        ])->assertStatus(201);
    }
}
