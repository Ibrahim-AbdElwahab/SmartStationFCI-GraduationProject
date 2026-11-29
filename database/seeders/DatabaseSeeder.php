<?php

namespace Database\Seeders;

use App\Models\ChargerPump;
use App\Models\GisCandidateSite;
use App\Models\QueueStatus;
use App\Models\Station;
use App\Models\StationService;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء حسابات الأدوار الأربعة
        $admin = User::create([
            'full_name' => 'System Admin',
            'email' => 'admin@smartstation.eg',
            'phone' => '01000000001',
            'password' => Hash::make('password123'),
            'role' => 'System_Admin',
        ]);

        $operator = User::create([
            'full_name' => 'Station Operator 1',
            'email' => 'operator@smartstation.eg',
            'phone' => '01000000002',
            'password' => Hash::make('password123'),
            'role' => 'Station_Operator',
        ]);

        $driver = User::create([
            'full_name' => 'Ibrahim Driver',
            'email' => 'driver@smartstation.eg',
            'phone' => '01000000003',
            'password' => Hash::make('password123'),
            'role' => 'Driver',
        ]);

        $investor = User::create([
            'full_name' => 'Green Energy Investor',
            'email' => 'investor@smartstation.eg',
            'phone' => '01000000004',
            'password' => Hash::make('password123'),
            'role' => 'Investor',
        ]);

        // 2. مواقع GIS المرشحة في العاصمة الإدارية الجديدة
        $site1 = GisCandidateSite::create([
            'site_name' => 'NAC-Site-01 (Government District Axis)',
            'study_area' => 'New Administrative Capital',
            'ahp_suitability_score' => 0.892,
            'solar_irradiance' => 5.85,
            'coverage_gap_rank' => 1,
            'analysis_date' => '2026-11-01',
        ]);
        DB::statement("UPDATE gis_candidate_sites SET geom = ST_GeogFromText('SRID=4326;POINT(31.7350 30.0150)') WHERE site_id = ?", [$site1->site_id]);

        $site2 = GisCandidateSite::create([
            'site_name' => 'NAC-Site-02 (Regional Ring Road North)',
            'study_area' => 'New Administrative Capital',
            'ahp_suitability_score' => 0.845,
            'solar_irradiance' => 5.78,
            'coverage_gap_rank' => 2,
            'analysis_date' => '2026-11-01',
        ]);
        DB::statement("UPDATE gis_candidate_sites SET geom = ST_GeogFromText('SRID=4326;POINT(31.7620 30.0320)') WHERE site_id = ?", [$site2->site_id]);

        // 3. محطة كهرباء موثقة تدعم الحجز (Verified EV Station)
        $station1 = Station::create([
            'operator_id' => $operator->user_id,
            'verified_by_admin_id' => $admin->user_id,
            'candidate_site_id' => $site1->site_id,
            'name' => 'NAC Central EV Fast Hub',
            'station_type' => 'EV',
            'address' => 'Bin Zayed North Axis, New Administrative Capital',
            'opening_hours' => ['daily' => '24/7'],
            'supports_booking' => true,
            'queue_capacity' => 6,
            'verification_status' => 'Verified',
        ]);
        DB::statement("UPDATE stations SET location = ST_GeogFromText('SRID=4326;POINT(31.7350 30.0150)') WHERE station_id = ?", [$station1->station_id]);

        ChargerPump::create([
            'station_id' => $station1->station_id,
            'unit_category' => 'EV_Charger',
            'connector_or_nozzle_type' => 'CCS2',
            'power_kw_or_pressure_bar' => 120.00,
            'availability_status' => 'Available',
        ]);

        StationService::create([
            'station_id' => $station1->station_id,
            'service_type' => 'Cafe & Lounge',
            'details' => 'High-speed Wi-Fi and waiting lounge',
            'is_available' => true,
        ]);

        QueueStatus::create([
            'station_id' => $station1->station_id,
            'reported_by_user_id' => $operator->user_id,
            'queue_category' => 'Empty',
            'estimated_wait_mins' => 0,
            'source_type' => 'operator_manual',
            'observed_at' => now(),
        ]);

        // 4. محطة هجينة موثقة (Verified Hybrid EV + CNG)
        $station2 = Station::create([
            'operator_id' => $operator->user_id,
            'verified_by_admin_id' => $admin->user_id,
            'name' => 'Al-Massa Hybrid Energy Station',
            'station_type' => 'Hybrid',
            'address' => 'Downtown District, New Administrative Capital',
            'opening_hours' => ['daily' => '06:00 - 02:00'],
            'supports_booking' => true,
            'queue_capacity' => 8,
            'verification_status' => 'Verified',
        ]);
        DB::statement("UPDATE stations SET location = ST_GeogFromText('SRID=4326;POINT(31.7120 30.0080)') WHERE station_id = ?", [$station2->station_id]);

        ChargerPump::create([
            'station_id' => $station2->station_id,
            'unit_category' => 'CNG_Pump',
            'connector_or_nozzle_type' => 'NGV1',
            'power_kw_or_pressure_bar' => 200.00,
            'availability_status' => 'Available',
        ]);

        QueueStatus::create([
            'station_id' => $station2->station_id,
            'reported_by_user_id' => $operator->user_id,
            'queue_category' => 'Medium',
            'estimated_wait_mins' => 12,
            'source_type' => 'operator_manual',
            'observed_at' => now(),
        ]);

        // 5. محطة غاز قيد المراجعة (Pending CNG - لاختبار لوحة الأدمن)
        $station3 = Station::create([
            'operator_id' => $operator->user_id,
            'name' => 'R7 South CNG Express',
            'station_type' => 'CNG',
            'address' => 'Residential District R7, New Administrative Capital',
            'opening_hours' => ['daily' => '24/7'],
            'supports_booking' => false,
            'queue_capacity' => 4,
            'verification_status' => 'Pending',
        ]);
        DB::statement("UPDATE stations SET location = ST_GeogFromText('SRID=4326;POINT(31.7480 29.9920)') WHERE station_id = ?", [$station3->station_id]);
    }
}
