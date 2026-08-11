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
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('paytabs');
            // PayTabs' transaction reference + echoed cart id from the body.
            $table->string('tran_ref')->nullable();
            $table->string('cart_id')->nullable();
            // The invoice we resolved the delivery to, when recognizable.
            $table->string('invoice_number')->nullable();
            // Outcome: ok | not_authorised | missing_signature | invalid_signature
            // | invalid_body | unknown_transaction | cart_id_mismatch
            $table->string('status');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['provider', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
