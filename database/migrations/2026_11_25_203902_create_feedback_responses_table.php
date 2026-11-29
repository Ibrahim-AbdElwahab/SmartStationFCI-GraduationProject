<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('feedback_responses', function (Blueprint $table) {
            $table->uuid('response_id')->primary();
            $table->foreignUuid('feedback_id')->constrained('feedbacks', 'feedback_id')->cascadeOnDelete();
            $table->foreignUuid('operator_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->text('response_text');
            $table->timestampTz('responded_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_responses');
    }
};
