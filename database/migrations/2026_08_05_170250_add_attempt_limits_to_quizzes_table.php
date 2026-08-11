<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            // null = unlimited attempts; otherwise students may take it at most
            // this many times.
            $table->unsignedInteger('max_attempts')->nullable()->after('duration_minutes');
            // Which attempt counts as the student's result: their best score,
            // or their latest attempt.
            $table->string('score_policy')->default('last')->after('max_attempts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['max_attempts', 'score_policy']);
        });
    }
};
