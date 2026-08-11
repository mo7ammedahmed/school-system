<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subject')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            // midterm | final | quiz
            $table->string('exam_type', 20)->default('quiz');
            $table->date('exam_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('room', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // One class can't sit two exams in the same slot.
            $table->unique(['school_class_id', 'semester_id', 'exam_date', 'start_time'], 'exam_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
