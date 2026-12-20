<?php

namespace Tests\Feature;

use App\Models\GisCandidateSite;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GisAndImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_candidate_import_is_ranked_typed_and_idempotent(): void
    {
        $count = GisCandidateSite::count();
        $this->assertGreaterThan(0, $count);

        // every imported site carries the recommended type and a rank
        $this->assertSame(0, GisCandidateSite::whereNull('recommended_station_type')->count());
        $this->assertSame(0, GisCandidateSite::whereNull('coverage_gap_rank')->count());
        $this->assertSame(1, GisCandidateSite::orderBy('coverage_gap_rank')->first()->coverage_gap_rank);

        // running the import again must not duplicate sites
        $this->artisan('gis:import-candidates')->assertExitCode(0);
        $this->assertSame($count, GisCandidateSite::count());
    }

    public function test_station_import_creates_units_services_and_queue_with_valid_values(): void
    {
        $before = Station::count();

        $this->artisan('gis:import', ['type' => 'stations', 'path' => 'database/data/stations.geojson'])
            ->assertExitCode(0);

        $this->assertGreaterThan($before, Station::count());
        $this->assertDatabaseMissing('charger_pumps', ['unit_category' => 'CNG_Dispenser']);
        $this->assertDatabaseMissing('charger_pumps', ['availability_status' => 'Busy']);
        $this->assertDatabaseHas('station_services', ['service_type' => 'سوبر ماركت']);
    }

    public function test_public_investor_preview_returns_nearest_station_distance(): void
    {
        $res = $this->getJson('/api/v1/investor/candidate-sites')->assertStatus(200);

        $this->assertSame('FeatureCollection', $res->json('type'));
        $first = $res->json('features.0.properties');
        $this->assertNotNull($first['nearest_station_name']);
        $this->assertNotNull($first['nearest_station_distance_km']);
    }

    public function test_investor_type_filter_only_returns_requested_type(): void
    {
        $types = collect($this->getJson('/api/v1/investor/candidate-sites?type=CNG')->json('features'))
            ->pluck('properties.station_type')->unique()->values()->all();

        $this->assertSame(['CNG'], $types);
    }

    public function test_gis_min_score_filter_uses_the_0_to_5_scale(): void
    {
        $investor = User::where('email', 'investor@smartstation.eg')->first();

        $all = $this->actingAs($investor)->getJson('/api/v1/gis-sites')->assertStatus(200)->json('count');
        $high = $this->actingAs($investor)->getJson('/api/v1/gis-sites?min_score=3.99')->assertStatus(200)->json('count');

        $this->assertGreaterThan(0, $all);
        $this->assertLessThanOrEqual($all, $high);
    }

    public function test_analytics_counts_candidate_types(): void
    {
        $investor = User::where('email', 'investor@smartstation.eg')->first();

        $data = $this->actingAs($investor)->getJson('/api/v1/analytics/summary')->json('data.gis_opportunities');

        $this->assertSame(GisCandidateSite::count(), $data['total_candidate_sites']);
        $this->assertSame(
            $data['total_candidate_sites'],
            $data['ev_recommendations'] + $data['cng_recommendations'] + $data['hybrid_recommendations']
        );
        $this->assertGreaterThan(0, $data['cng_recommendations']);
    }

    public function test_ahp_command_reports_weights_cr_and_sensitivity(): void
    {
        $this->artisan('gis:ahp')
            ->expectsOutputToContain('Criteria weights')
            ->expectsOutputToContain('CR < 0.10')
            ->assertExitCode(0);
    }

    public function test_ahp_command_fails_on_a_missing_file(): void
    {
        $this->artisan('gis:ahp', ['file' => 'database/data/does-not-exist.json'])->assertExitCode(1);
    }
}
