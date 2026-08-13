<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_deliveries', function (Blueprint $table) {
            $table->id();
            // Who the message was intended for (the parent user), when known.
            $table->nullableMorphs('notifiable');
            $table->string('phone', 30);
            $table->string('provider', 30);
            $table->string('message', 500);
            $table->string('status', 20); // delivered | failed
            $table->string('external_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_deliveries');
    }
};
