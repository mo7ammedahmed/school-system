<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A subject can be assigned to a class only once — the database should
     * enforce it, not just the controller's pre-check.
     */
    public function up(): void
    {
        Schema::table('class_subject', function (Blueprint $table) {
            $table->unique(['school_class_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::table('class_subject', function (Blueprint $table) {
            $table->dropUnique(['school_class_id', 'subject_id']);
        });
    }
};
