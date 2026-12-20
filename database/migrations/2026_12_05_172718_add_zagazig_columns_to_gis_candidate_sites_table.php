<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gis_candidate_sites', function (Blueprint $table) {
            if (! Schema::hasColumn('gis_candidate_sites', 'source_fid')) {
                $table->unsignedInteger('source_fid')->nullable()->unique();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'station_type')) {
                $table->string('station_type', 20)->nullable();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'corridor')) {
                $table->string('corridor', 150)->nullable();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'land_score')) {
                $table->decimal('land_score', 6, 3)->nullable();
            }
            if (! Schema::hasColumn('gis_candidate_sites', 'created_at')) {
                $table->timestamps();
            }
        });

        // 'geom' already exists (geography) from the create migration; only add it if somehow missing.
        if (! Schema::hasColumn('gis_candidate_sites', 'geom')) {
            DB::statement('ALTER TABLE gis_candidate_sites ADD COLUMN geom geography(Geometry, 4326)');
        }
    }

    public function down(): void
    {
        Schema::table('gis_candidate_sites', function (Blueprint $table) {
            $cols = array_filter(
                ['source_fid', 'station_type', 'corridor', 'latitude', 'longitude', 'land_score'],
                fn ($col) => Schema::hasColumn('gis_candidate_sites', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
