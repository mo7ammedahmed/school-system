<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A user account may be linked to at most one student record and at most
     * one teacher record, so the same login cannot masquerade as two people.
     * MySQL allows multiple NULLs in unique indexes, so unlinked records are
     * unaffected.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unique('user_id');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }
};
