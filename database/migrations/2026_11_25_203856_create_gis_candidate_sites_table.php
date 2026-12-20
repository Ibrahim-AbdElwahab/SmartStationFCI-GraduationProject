<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gis_candidate_sites', function (Blueprint $table) {
            $table->uuid('site_id')->primary();
            $table->string('site_name', 150);
            $table->string('study_area', 150)->default('Zagazig, Sharqia, Egypt');
            $table->decimal('ahp_suitability_score', 6, 3); // AHP final score on a 0-5 scale
            $table->decimal('solar_irradiance', 8, 2)->nullable();
            $table->integer('coverage_gap_rank')->nullable();
            $table->date('analysis_date');
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE gis_candidate_sites ADD COLUMN geom geography(Geometry, 4326);');
        DB::statement('CREATE INDEX gis_sites_geom_idx ON gis_candidate_sites USING GIST (geom);');
    }

    public function down(): void
    {
        Schema::dropIfExists('gis_candidate_sites');
    }
};
