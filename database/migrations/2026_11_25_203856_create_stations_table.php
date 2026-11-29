<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stations', function (Blueprint $table) {
            $table->uuid('station_id')->primary();
            $table->foreignUuid('operator_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignUuid('verified_by_admin_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->foreignUuid('candidate_site_id')->nullable()->constrained('gis_candidate_sites', 'site_id')->nullOnDelete();
            $table->string('name', 150);
            $table->string('station_type', 20);
            $table->text('address');
            $table->jsonb('opening_hours')->nullable();
            $table->boolean('supports_booking')->default(false);
            $table->integer('queue_capacity')->default(0);
            $table->string('verification_status', 30)->default('Pending');
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE stations ADD COLUMN location geography(Point, 4326);');
        DB::statement('CREATE INDEX stations_location_idx ON stations USING GIST (location);');
    }

    public function down(): void
    {
        Schema::dropIfExists('stations');
    }
};
