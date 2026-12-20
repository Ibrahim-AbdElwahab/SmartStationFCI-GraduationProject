<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charger_pumps', function (Blueprint $table) {
            $table->uuid('unit_id')->primary();
            $table->foreignUuid('station_id')->constrained('stations', 'station_id')->cascadeOnDelete();
            $table->string('unit_category', 30);
            $table->string('connector_or_nozzle_type', 50);
            $table->decimal('power_kw_or_pressure_bar', 8, 2)->nullable();
            $table->string('availability_status', 30)->default('Unknown');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charger_pumps');
    }
};
