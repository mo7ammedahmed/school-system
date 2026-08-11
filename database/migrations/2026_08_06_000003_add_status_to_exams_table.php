<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            // scheduled | in_progress | completed
            $table->string('status', 20)->default('scheduled');
            // The exam's total point value, used to pre-fill result rows.
            $table->decimal('max_score', 6, 2)->default(100);
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['status', 'max_score']);
        });
    }
};
