<?php

namespace Database\Seeders;

use App\Models\ChargerPump;
use App\Models\GisCandidateSite;
use App\Models\QueueStatus;
use App\Models\Station;
use App\Models\StationService;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for the Zagazig (Sharqia) study area.
 * Demo accounts all use the password "password123" — change/remove them before any real deployment.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Demo accounts (one per role)
        $admin = $this->user('System Admin', 'admin@smartstation.eg', '01000000001', 'System_Admin');
        $operator = $this->user('Station Operator 1', 'operator@smartstation.eg', '01000000002', 'Station_Operator');
        $this->user('Ibrahim Driver', 'driver@smartstation.eg', '01000000003', 'Driver');
        $this->user('Green Energy Investor', 'investor@smartstation.eg', '01000000004', 'Investor');

        // 2. GIS candidate sites from the AHP analysis (database/data/*.geojson)
        Artisan::call('gis:import-candidates');
        $site1 = GisCandidateSite::orderBy('coverage_gap_rank')->first();

        // 3. Verified EV station that supports booking
        $station1 = Station::create([
            'operator_id'          => $operator->user_id,
            'verified_by_admin_id' => $admin->user_id,
            'candidate_site_id'    => $site1?->site_id,
            'name'                 => 'Zagazig University EV Fast Hub',
            'station_type'         => 'EV',
            'address'              => 'University District, Zagazig, Sharqia',
            'opening_hours'        => ['daily' => '24/7'],
            'supports_booking'     => true,
            'queue_capacity'       => 6,
            'verification_status'  => 'Verified',
        ]);
        $this->locate($station1, 31.4737, 30.5906);

        ChargerPump::create([
            'station_id'               => $station1->station_id,
            'unit_category'            => 'EV_Charger',
            'connector_or_nozzle_type' => 'CCS2',
            'power_kw_or_pressure_bar' => 120.00,
            'availability_status'      => 'Available',
        ]);

        StationService::create([
            'station_id'   => $station1->station_id,
            'service_type' => 'Cafe & Lounge',
            'details'      => 'High-speed Wi-Fi and waiting lounge',
            'is_available' => true,
        ]);

        $this->queue($station1, $operator, 'Empty', 0);

        // 4. Verified hybrid station (EV + CNG)
        $station2 = Station::create([
            'operator_id'          => $operator->user_id,
            'verified_by_admin_id' => $admin->user_id,
            'name'                 => 'Al-Massa Hybrid Energy Station',
            'station_type'         => 'Hybrid',
            'address'              => 'Belbeis Road, Zagazig, Sharqia',
            'opening_hours'        => ['daily' => '06:00 - 02:00'],
            'supports_booking'     => true,
            'queue_capacity'       => 8,
            'verification_status'  => 'Verified',
        ]);
        $this->locate($station2, 31.5050, 30.5850);

        ChargerPump::create([
            'station_id'               => $station2->station_id,
            'unit_category'            => 'CNG_Pump',
            'connector_or_nozzle_type' => 'NGV1',
            'power_kw_or_pressure_bar' => 200.00,
            'availability_status'      => 'Available',
        ]);

        $this->queue($station2, $operator, 'Medium', 12);

        // 5. Pending CNG station (to demo the admin verification flow)
        $station3 = Station::create([
            'operator_id'         => $operator->user_id,
            'name'                => 'El-Ahrar CNG Express',
            'station_type'        => 'CNG',
            'address'             => 'El-Ahrar Road, Zagazig, Sharqia',
            'opening_hours'       => ['daily' => '24/7'],
            'supports_booking'    => false,
            'queue_capacity'      => 4,
            'verification_status' => 'Pending',
        ]);
        $this->locate($station3, 31.4832, 30.5756);
    }

    private function user(string $name, string $email, string $phone, string $role): User
    {
        return User::create([
            'full_name' => $name,
            'email'     => $email,
            'phone'     => $phone,
            'password'  => Hash::make('password123'),
            'role'      => $role,
        ]);
    }

    private function locate(Station $station, float $lng, float $lat): void
    {
        DB::statement(
            'UPDATE stations SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE station_id = ?',
            [$lng, $lat, $station->station_id]
        );
    }

    private function queue(Station $station, User $reporter, string $category, int $waitMins): void
    {
        QueueStatus::create([
            'station_id'          => $station->station_id,
            'reported_by_user_id' => $reporter->user_id,
            'queue_category'      => $category,
            'estimated_wait_mins' => $waitMins,
            'source_type'         => 'operator_manual',
            'observed_at'         => now(),
        ]);
    }
}
