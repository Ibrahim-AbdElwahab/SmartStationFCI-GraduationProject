<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * observed_at was stored with 1-second precision, so two queue updates inside the same
 * second were ordered arbitrarily and "latest queue status" could return a stale row.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE queue_statuses ALTER COLUMN observed_at TYPE timestamptz(6)');
        DB::statement('ALTER TABLE queue_statuses ALTER COLUMN observed_at SET DEFAULT CURRENT_TIMESTAMP');
        DB::statement('CREATE INDEX IF NOT EXISTS queue_statuses_station_observed_idx ON queue_statuses (station_id, observed_at DESC)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS queue_statuses_station_observed_idx');
        DB::statement('ALTER TABLE queue_statuses ALTER COLUMN observed_at TYPE timestamptz(0)');
    }
};
