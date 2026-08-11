<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subject')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            // 1 = Sunday … 7 = Saturday (school-week starts on Sunday).
            $table->unsignedTinyInteger('day_of_week');
            // 1 … 12 (period slot within the day).
            $table->unsignedTinyInteger('period');
            $table->string('room')->nullable();
            $table->timestamps();

            // One class can't have two lessons in the same slot.
            $table->unique(['school_class_id', 'semester_id', 'day_of_week', 'period'], 'timetable_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
    }
};
