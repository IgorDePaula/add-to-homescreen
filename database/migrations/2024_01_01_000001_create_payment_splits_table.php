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
        Schema::create('payment_splits', function (Blueprint $table) {
            $table->id();
            $table->string('payment_intent_id')->unique();
            $table->bigInteger('total_amount'); // Amount in cents
            $table->string('currency', 3)->default('USD');
            $table->bigInteger('platform_fee_amount')->nullable();
            $table->decimal('platform_fee_percentage', 5, 2)->default(0);
            $table->string('customer_email')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('stripe_transfer_group')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['payment_status']);
            $table->index(['currency']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_splits');
    }
};