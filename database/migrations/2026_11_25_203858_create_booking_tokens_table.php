<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_tokens', function (Blueprint $table) {
            $table->uuid('booking_id')->primary();
            $table->foreignUuid('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignUuid('station_id')->constrained('stations', 'station_id')->cascadeOnDelete();
            $table->foreignUuid('unit_id')->nullable()->constrained('charger_pumps', 'unit_id')->nullOnDelete();
            $table->string('booking_mode', 20)->default('queue_token');
            $table->string('token_code', 50)->unique();
            $table->timestampTz('slot_start_at')->nullable();
            $table->timestampTz('slot_end_at')->nullable();
            $table->timestampTz('issued_at')->useCurrent();
            $table->timestampTz('expires_at');
            $table->string('status', 30)->default('Confirmed');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_tokens');
    }
};
