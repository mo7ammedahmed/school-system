<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            // The exam result this grade mirrors (nullable — manual entries
            // have no link). Unique so one result maps to exactly one grade.
            // Cascade: deleting a result (or its exam) removes the mirror too,
            // so no orphan grade rows can outlive the exam that produced them.
            $table->foreignId('exam_result_id')
                ->nullable()
                ->unique()
                ->constrained('exam_results')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_result_id');
        });
    }
};
