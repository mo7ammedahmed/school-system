<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A message now belongs to exactly one of: a 1:1 conversation OR a group
     * channel. conversation_id becomes nullable so the same table serves both.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('messages', function (Blueprint $table) {
            $table->unsignedBigInteger('conversation_id')->nullable()->change();
            $table->unsignedBigInteger('channel_id')->nullable()->after('conversation_id');
            $table->foreign('channel_id')->references('id')->on('channels')->cascadeOnDelete();
            $table->index('channel_id');
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['channel_id']);
            $table->dropIndex(['channel_id']);
            $table->dropColumn('channel_id');
            $table->unsignedBigInteger('conversation_id')->nullable(false)->change();
        });

        Schema::enableForeignKeyConstraints();
    }
};
