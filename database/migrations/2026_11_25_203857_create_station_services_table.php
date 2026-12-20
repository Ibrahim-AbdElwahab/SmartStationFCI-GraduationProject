<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('station_services', function (Blueprint $table) {
            $table->uuid('service_id')->primary();
            $table->foreignUuid('station_id')->constrained('stations', 'station_id')->cascadeOnDelete();
            $table->string('service_type', 50);
            $table->text('details')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('station_services');
    }
};
