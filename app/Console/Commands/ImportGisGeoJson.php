<?php

namespace App\Console\Commands;

use App\Models\GisCandidateSite;
use App\Models\Station;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportGisGeoJson extends Command
{
    protected $signature = 'gis:import
                            {target : Either "stations" for current stations or "recommendations" for investor sites}
                            {file : Path to the .geojson file}';

    protected $description = 'Import current stations or GIS candidate sites from a WGS84 GeoJSON file into PostGIS';

    public function handle(): int
    {
        $target = strtolower($this->argument('target'));
        $filePath = $this->argument('file');

        if (!in_array($target, ['stations', 'recommendations'], true)) {
            $this->error('Target must be either "stations" or "recommendations".');
            return self::FAILURE;
        }

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return self::FAILURE;
        }

        $geoJson = json_decode(file_get_contents($filePath), true);
        if (!$geoJson || !isset($geoJson['features']) || !is_array($geoJson['features'])) {
            $this->error('Invalid GeoJSON format: missing "features" array.');
            return self::FAILURE;
        }

        $count = 0;

        if ($target === 'stations') {
            $defaultOwner = User::where('role', 'System_Admin')->first() ?? User::first();
            if (!$defaultOwner) {
                $this->error('No users found in database. Run php artisan db:seed first.');
                return self::FAILURE;
            }

            foreach ($geoJson['features'] as $feature) {
                $props = $feature['properties'] ?? [];
                $geometry = $feature['geometry'] ?? null;
                if (!$geometry) {
                    continue;
                }

                $name = $props['name'] ?? $props['station_name'] ?? 'Unnamed Station';
                $rawType = strtoupper(trim($props['station_type'] ?? $props['type'] ?? 'EV'));
                $stationType = match (true) {
                    str_contains($rawType, 'HYBRID') => 'Hybrid',
                    str_contains($rawType, 'CNG'), str_contains($rawType, 'GAS') => 'CNG',
                    default => 'EV',
                };
                $address = $props['address'] ?? $props['city'] ?? 'New Administrative Capital';

                $station = Station::create([
                    'operator_id'          => $defaultOwner->user_id,
                    'verified_by_admin_id' => $defaultOwner->user_id,
                    'name'                 => $name,
                    'station_type'         => $stationType,
                    'address'              => $address,
                    'opening_hours'        => ['daily' => '24/7'],
                    'supports_booking'     => true,
                    'queue_capacity'       => 6,
                    'verification_status'  => 'Verified',
                ]);

                $geomJson = json_encode($geometry);
                DB::statement(
                    'UPDATE stations SET location = ST_Centroid(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326))::geography WHERE station_id = ?',
                    [$geomJson, $station->station_id]
                );

                $count++;
            }

            $this->info("Successfully imported {$count} current stations into PostGIS.");
            return self::SUCCESS;
        }

        foreach ($geoJson['features'] as $feature) {
            $props = $feature['properties'] ?? [];
            $geometry = $feature['geometry'] ?? null;
            if (!$geometry) {
                continue;
            }

            $rawType = strtoupper(trim(
                $props['recommended_station_type']
                    ?? $props['recommend_station_type']
                    ?? $props['recommend _station _type']
                    ?? $props['type']
                    ?? 'EV'
            ));

            $recType = match (true) {
                str_contains($rawType, 'HYBRID') => 'Hybrid',
                str_contains($rawType, 'CNG'), str_contains($rawType, 'GAS') => 'CNG',
                default => 'EV',
            };

            $site = GisCandidateSite::create([
                'site_name'                => $props['site_name'] ?? $props['name'] ?? 'Candidate Site ' . ($count + 1),
                'study_area'               => $props['study_area'] ?? $props['city'] ?? 'New Administrative Capital',
                'recommended_station_type' => $recType,
                'ahp_suitability_score'    => (float) ($props['ahp_suitability_score'] ?? $props['ahp_score'] ?? 0.800),
                'solar_irradiance'         => isset($props['solar_irradiance']) ? (float) $props['solar_irradiance'] : null,
                'coverage_gap_rank'        => isset($props['coverage_gap_rank']) ? (int) $props['coverage_gap_rank'] : null,
                'analysis_date'            => $props['analysis_date'] ?? now()->toDateString(),
            ]);

            $geomJson = json_encode($geometry);
            DB::statement(
                'UPDATE gis_candidate_sites SET geom = ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)::geography WHERE site_id = ?',
                [$geomJson, $site->site_id]
            );

            $count++;
        }

        $this->info("Successfully imported {$count} GIS candidate sites into PostGIS.");
        return self::SUCCESS;
    }
}
