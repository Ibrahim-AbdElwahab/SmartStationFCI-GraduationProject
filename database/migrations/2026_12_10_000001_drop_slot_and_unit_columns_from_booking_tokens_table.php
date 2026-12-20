<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project scope (V1.4): bookings are Electronic Queue Tokens only —
 * no scheduled time slots and no reservation of a specific charger/pump.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_tokens', function (Blueprint $table) {
            if (Schema::hasColumn('booking_tokens', 'unit_id')) {
                $table->dropConstrainedForeignId('unit_id');
            }
        });

        Schema::table('booking_tokens', function (Blueprint $table) {
            foreach (['slot_start_at', 'slot_end_at'] as $column) {
                if (Schema::hasColumn('booking_tokens', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking_tokens', function (Blueprint $table) {
            $table->foreignUuid('unit_id')->nullable()->constrained('charger_pumps', 'unit_id')->nullOnDelete();
            $table->timestampTz('slot_start_at')->nullable();
            $table->timestampTz('slot_end_at')->nullable();
        });
    }
};
