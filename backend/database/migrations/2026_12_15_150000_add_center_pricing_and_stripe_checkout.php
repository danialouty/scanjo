<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('center_procedures', function (Blueprint $table) {
            $table->decimal('full_price', 10, 3)->nullable();
            $table->decimal('deposit_percentage', 5, 2)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 10, 3)->change();
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['stripe_checkout_session_id']);
            $table->dropColumn(['stripe_checkout_session_id', 'stripe_payment_intent_id']);
            $table->decimal('amount', 10, 2)->change();
        });

        Schema::table('center_procedures', function (Blueprint $table) {
            $table->dropColumn(['full_price', 'deposit_percentage']);
        });
    }
};
