<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_statuses', function (Blueprint $table) {
            $table->uuid('queue_status_id')->primary();
            $table->foreignUuid('station_id')->constrained('stations', 'station_id')->cascadeOnDelete();
            $table->foreignUuid('reported_by_user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('queue_category', 20)->default('Unknown');
            $table->integer('estimated_wait_mins')->nullable();
            $table->string('source_type', 30)->default('operator_manual');
            $table->timestampTz('observed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_statuses');
    }
};
