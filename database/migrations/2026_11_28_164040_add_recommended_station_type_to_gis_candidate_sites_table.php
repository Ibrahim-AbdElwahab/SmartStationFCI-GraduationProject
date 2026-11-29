<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gis_candidate_sites', function (Blueprint $table) {
            $table->string('recommended_station_type', 20)->default('EV')->after('study_area');
        });
    }

    public function down(): void
    {
        Schema::table('gis_candidate_sites', function (Blueprint $table) {
            $table->dropColumn('recommended_station_type');
        });
    }
};
