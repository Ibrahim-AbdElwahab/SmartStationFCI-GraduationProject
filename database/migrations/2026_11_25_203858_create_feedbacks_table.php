<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->uuid('feedback_id')->primary();
            $table->foreignUuid('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignUuid('station_id')->constrained('stations', 'station_id')->cascadeOnDelete();
            $table->string('category', 30);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment_text');
            $table->string('ticket_status', 30)->default('Received');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};
