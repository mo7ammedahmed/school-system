<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // 0 = whole-day register (legacy behaviour); 1…12 = a specific
            // timetable period within the day. Stored NOT NULL with a zero
            // default so the unique index below fully protects every row
            // (a nullable period would let MySQL treat NULLs as distinct).
            $table->unsignedTinyInteger('period')->default(0)->after('semester_id');

            // The NEW unique index must exist before the old one is dropped:
            // InnoDB uses the (student_id, …) index to back the student_id
            // foreign key, and refuses to drop it while it is still the FK's
            // only index (error 1553).
            $table->unique(
                ['student_id', 'school_class_id', 'attendance_date', 'period'],
                'attendance_student_class_date_period_unique'
            );
            $table->dropUnique('attendance_student_class_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // Mirror the up() ordering: the original (student, class, date)
            // unique is what backs the student_id foreign key, so it must be
            // created while the period-wide index still exists — dropping the
            // period index first would trip InnoDB error 1553. (Note: rolling
            // back on a database that actually stored per-period rows will
            // fail on duplicate keys, which is the safe behaviour — silently
            // collapsing periods would lose data.)
            $table->unique(['student_id', 'school_class_id', 'attendance_date'], 'attendance_student_class_date_unique');
            $table->dropUnique('attendance_student_class_date_period_unique');
            $table->dropColumn('period');
        });
    }
};
