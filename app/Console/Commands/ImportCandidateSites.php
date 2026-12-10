<?php

namespace App\Console\Commands;

use App\Models\GisCandidateSite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportCandidateSites extends Command
{
    protected $signature = 'gis:import-candidates {--path=zagazig_candidate_stations_final.geojson}';
    protected $description = 'Import Zagazig GIS candidate stations from GeoJSON into PostGIS';

    public function handle(): int
    {
        $filename = ltrim($this->option('path'), '/');
        $fullPath = storage_path('app/' . $filename);

        if (!File::exists($fullPath)) {
            $fullPath = database_path('data/' . $filename);
        }

        if (!File::exists($fullPath)) {
            $this->error("File not found at: {$fullPath}");
            return self::FAILURE;
        }

        $geojson = json_decode(File::get($fullPath), true);

        if (!isset($geojson['features']) || !is_array($geojson['features'])) {
            $this->error('Invalid GeoJSON FeatureCollection.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($geojson) {
            foreach ($geojson['features'] as $feature) {
                $props = $feature['properties'] ?? [];
                $coords = $feature['geometry']['coordinates'] ?? [];

                $lng = (float) ($coords[0] ?? $props['longitude'] ?? 0);
                $lat = (float) ($coords[1] ?? $props['latitude'] ?? 0);

                GisCandidateSite::updateOrCreate(
                    ['source_fid' => (int) $props['fid']],
                    [
                        'site_name'             => $props['site_name'],
                        'station_type'          => $props['station_type'],
                        'recommended_station_type' => $props['station_type'],
                        'corridor'              => $props['corridor'] ?? null,
                        'study_area'            => config('smartstation.study_area'),
                        'latitude'              => $lat,
                        'longitude'             => $lng,
                        'ahp_suitability_score' => (float) $props['final_score'],
                        'solar_irradiance'      => isset($props['solar_score']) ? (float) $props['solar_score'] : null,
                        'land_score'            => isset($props['land_score']) ? (float) $props['land_score'] : null,
                        'analysis_date'         => now()->toDateString(),
                        'geom'                  => DB::raw("ST_SetSRID(ST_MakePoint({$lng}, {$lat}), 4326)::geography"),
                    ]
                );
            }

            $ranked = GisCandidateSite::orderByDesc('ahp_suitability_score')->get();
            foreach ($ranked as $index => $item) {
                $item->update(['coverage_gap_rank' => $index + 1]);
            }
        });

        $count = GisCandidateSite::count();
        $this->info("Successfully imported and ranked {$count} GIS candidate sites for Zagazig.");

        return self::SUCCESS;
    }
}
