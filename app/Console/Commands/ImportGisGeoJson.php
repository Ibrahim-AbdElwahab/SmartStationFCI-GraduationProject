<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportGisGeoJson extends Command
{
    protected $signature = 'gis:import {type : stations or candidate} {path : Path to GeoJSON file}';
    protected $description = 'Import GeoJSON features into PostGIS and auto-populate station pumps, services, and queues';

    public function handle(): int
    {
        $type = $this->argument('type');
        $path = base_path($this->argument('path'));

        if (!File::exists($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $geojson = json_decode(File::get($path), true);
        $features = $geojson['features'] ?? [];

        if (empty($features)) {
            $this->warn('No features found in GeoJSON file.');
            return self::SUCCESS;
        }

        if ($type === 'stations') {
            $count = $this->importStations($features);
            $this->info("Successfully imported {$count} current stations with pumps, services & queue status into PostGIS.");
            return self::SUCCESS;
        }

        if ($type === 'candidate') {
            $count = $this->importCandidateSites($features);
            $this->info("Successfully imported {$count} candidate sites into PostGIS.");
            return self::SUCCESS;
        }

        $this->error('Invalid type. Use "stations" or "candidate".');
        return self::FAILURE;
    }

    private function importStations(array $features): int
    {
        // جلب UUID لمشغل أو أدمن حقيقي من جدول users لربط المحطات به
        $operatorId = DB::table('users')
            ->whereIn('role', ['Station_Operator', 'System_Admin'])
            ->value('user_id') ?? DB::table('users')->value('user_id');

        if (!$operatorId) {
            $this->error('No users found in database. Run: php artisan db:seed');
            return 0;
        }

        $sampleWaits = [3, 12, 6, 18, 4, 14, 2, 8, 5, 11];
        $imported = 0;

        foreach ($features as $index => $feature) {
            $props = $feature['properties'] ?? [];
            $coords = $feature['geometry']['coordinates'] ?? null;

            if (!$coords || count($coords) < 2) {
                continue;
            }

            $lng = (float) $coords[0];
            $lat = (float) $coords[1];
            $stationType = $props['station_type'] ?? $props['type'] ?? 'CNG';
            $name = $props['name'] ?? $props['site_name'] ?? 'Unnamed Station';
            $address = $props['address'] ?? 'Zagazig, Sharqia';
            $stationId = (string) Str::uuid();

            $stationData = $this->prepareRow('stations', [
                'station_id'          => $stationId,
                'operator_id'         => $operatorId,
                'name'                => $name,
                'station_type'        => $stationType,
                'address'             => $address,
                'latitude'            => $lat,
                'longitude'           => $lng,
                'verification_status' => 'Verified',
                'supports_booking'    => true,
                'opening_hours'       => json_encode(['daily' => 'يومياً على مدار 24 ساعة'], JSON_UNESCAPED_UNICODE),
            ], "ST_Force2D(ST_SetSRID(ST_MakePoint({$lng}, {$lat}), 4326))");

            DB::table('stations')->insert($stationData);

            $waitMins = $sampleWaits[$index % count($sampleWaits)];
            $this->seedStationAssets($stationId, $stationType, $waitMins);
            $imported++;
        }

        return $imported;
    }

    private function seedStationAssets(string $stationId, string $stationType, int $waitMins): void
    {
        // 1. توليد الطرمبات أو الشواحن حسب نوع المحطة
        if ($stationType === 'CNG') {
            $units = [
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 High-Flow #1', 'power_kw_or_pressure_bar' => 200, 'availability_status' => 'Available'],
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 High-Flow #2', 'power_kw_or_pressure_bar' => 200, 'availability_status' => 'Available'],
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 Standard #3', 'power_kw_or_pressure_bar' => 200, 'availability_status' => $waitMins > 10 ? 'Busy' : 'Available'],
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 Standard #4', 'power_kw_or_pressure_bar' => 200, 'availability_status' => 'Available'],
            ];
        } elseif ($stationType === 'EV') {
            $units = [
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'CCS2 DC Fast #1', 'power_kw_or_pressure_bar' => 120, 'availability_status' => 'Available'],
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'CCS2 DC Fast #2', 'power_kw_or_pressure_bar' => 120, 'availability_status' => $waitMins > 10 ? 'Busy' : 'Available'],
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'Type 2 AC #3', 'power_kw_or_pressure_bar' => 22, 'availability_status' => 'Available'],
            ];
        } else {
            $units = [
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 High-Flow #1', 'power_kw_or_pressure_bar' => 200, 'availability_status' => 'Available'],
                ['unit_category' => 'CNG_Dispenser', 'connector_or_nozzle_type' => 'NGV1 High-Flow #2', 'power_kw_or_pressure_bar' => 200, 'availability_status' => 'Busy'],
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'CCS2 DC Fast #1', 'power_kw_or_pressure_bar' => 150, 'availability_status' => 'Available'],
                ['unit_category' => 'EV_Charger', 'connector_or_nozzle_type' => 'Type 2 AC #2', 'power_kw_or_pressure_bar' => 22, 'availability_status' => 'Available'],
            ];
        }

        foreach ($units as $unit) {
            DB::table('charger_pumps')->insert($this->prepareRow('charger_pumps', array_merge($unit, [
                'station_id' => $stationId,
            ])));
        }

        // 2. توليد الخدمات المتاحة داخل المحطة
        $services = [
            ['service_type' => 'سوبر ماركت', 'details' => 'مفتوح 24 ساعة'],
            ['service_type' => 'ضبط إطارات وزيوت', 'details' => 'خدمة سريعة'],
            ['service_type' => 'كافيه واستراحة', 'details' => $stationType !== 'CNG' ? 'مجهز لانتظار الشحن' : 'متاح'],
        ];

        foreach ($services as $srv) {
            DB::table('services')->insert($this->prepareRow('services', array_merge($srv, [
                'station_id' => $stationId,
            ])));
        }

        // 3. تسجيل حالة الطابور المبدئية
        $category = $waitMins <= 7 ? 'Low' : ($waitMins <= 15 ? 'Medium' : 'Crowded');
        DB::table('queue_statuses')->insert($this->prepareRow('queue_statuses', [
            'station_id'          => $stationId,
            'queue_category'      => $category,
            'estimated_wait_mins' => $waitMins,
            'vehicles_count'      => max(0, (int) round($waitMins / 3)),
        ]));
    }

    private function importCandidateSites(array $features): int
    {
        $imported = 0;

        foreach ($features as $index => $feature) {
            $props = $feature['properties'] ?? [];
            $geometryJson = json_encode($feature['geometry']);
            $coords = $feature['geometry']['coordinates'] ?? [31.5050, 30.5850];
            $lng = is_array($coords[0]) ? (float) $coords[0][0] : (float) $coords[0];
            $lat = is_array($coords[0]) ? (float) $coords[0][1] : (float) $coords[1];

            $row = $this->prepareRow('gis_candidate_sites', [
                'site_name'                => $props['site_name'] ?? 'Zagazig-Site-' . ($index + 1),
                'study_area'               => $props['study_area'] ?? 'Zagazig',
                'recommended_station_type' => $props['recommended_station_type'] ?? 'Hybrid',
                'ahp_suitability_score'    => (float) ($props['ahp_suitability_score'] ?? 0.85),
                'solar_irradiance'         => (float) ($props['solar_irradiance'] ?? 5.75),
                'coverage_gap_rank'        => (int) ($props['coverage_gap_rank'] ?? ($index + 1)),
                'analysis_date'            => $props['analysis_date'] ?? now()->toDateString(),
                'latitude'                 => $lat,
                'longitude'                => $lng,
            ], "ST_Force2D(ST_SetSRID(ST_GeomFromGeoJSON('{$geometryJson}'), 4326))");

            DB::table('gis_candidate_sites')->insert($row);
            $imported++;
        }

        return $imported;
    }

    private function prepareRow(string $table, array $data, ?string $spatialSql = null): array
    {
        $columns = Schema::getColumns($table);
        $columnNames = array_column($columns, 'name');

        foreach ($columns as $col) {
            $name = $col['name'];

            // تعبئة عمود PostGIS تلقائياً أياً كان اسمه (location أو geom أو boundary)
            if ($spatialSql && in_array($col['type_name'], ['geometry', 'geography'], true)) {
                $data[$name] = DB::raw($spatialSql);
                continue;
            }

            if (array_key_exists($name, $data)) {
                continue;
            }

            if ($col['type_name'] === 'uuid' && !$col['nullable'] && empty($col['default'])) {
                $data[$name] = (string) Str::uuid();
            }

            if (in_array($name, ['recorded_at', 'created_at', 'updated_at'], true)) {
                $data[$name] = now();
            }
        }

        return array_intersect_key($data, array_flip($columnNames));
    }
}
