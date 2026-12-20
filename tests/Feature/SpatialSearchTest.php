<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpatialSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_results_are_sorted_by_distance_and_carry_distance_km(): void
    {
        // standing next to "Zagazig University EV Fast Hub"
        $data = $this->getJson('/api/v1/stations?lat=30.5906&lng=31.4737&radius=15')
            ->assertStatus(200)->json('data');

        $this->assertSame('Zagazig University EV Fast Hub', $data[0]['name']);
        $this->assertLessThan(0.1, $data[0]['distance_km']);
        $this->assertGreaterThan($data[0]['distance_km'], $data[1]['distance_km']);
        // the second station is ~3.4 km away
        $this->assertEqualsWithDelta(3.4, $data[1]['distance_km'], 0.4);
    }

    public function test_radius_filters_out_far_stations(): void
    {
        $this->getJson('/api/v1/stations?lat=30.5906&lng=31.4737&radius=1')
            ->assertStatus(200)->assertJsonPath('count', 1);
    }

    public function test_invalid_coordinates_are_rejected(): void
    {
        $this->getJson('/api/v1/stations?lat=999&lng=31.4')->assertStatus(422);
        $this->getJson('/api/v1/stations?lat=30.5&lng=-181')->assertStatus(422);
        $this->getJson('/api/v1/stations?lat=abc&lng=31.4')->assertStatus(422);
    }

    public function test_type_filter(): void
    {
        $types = collect($this->getJson('/api/v1/stations?type=Hybrid')->json('data'))->pluck('station_type')->unique()->all();

        $this->assertSame(['Hybrid'], $types);
    }

    public function test_station_creation_rejects_invalid_coordinates(): void
    {
        $operator = User::where('email', 'operator@smartstation.eg')->first();

        $this->actingAs($operator)->postJson('/api/v1/stations', [
            'name' => 'Bad Coords',
            'station_type' => 'EV',
            'address' => 'Nowhere',
            'latitude' => 123.4,
            'longitude' => 31.5,
        ])->assertStatus(422);

        $this->assertSame(0, Station::where('name', 'Bad Coords')->count());
    }

    public function test_created_station_is_stored_at_the_given_point(): void
    {
        $operator = User::where('email', 'operator@smartstation.eg')->first();

        $res = $this->actingAs($operator)->postJson('/api/v1/stations', [
            'name' => 'Point Check',
            'station_type' => 'EV',
            'address' => 'Zagazig',
            'latitude' => 30.6000,
            'longitude' => 31.5100,
        ])->assertStatus(201);

        $this->assertEqualsWithDelta(30.6000, $res->json('data.latitude'), 0.0001);
        $this->assertEqualsWithDelta(31.5100, $res->json('data.longitude'), 0.0001);
    }
}
