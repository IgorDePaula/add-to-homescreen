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
        Schema::create('split_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_split_id')->constrained()->onDelete('cascade');
            $table->string('stripe_account_id');
            $table->bigInteger('amount'); // Amount in cents
            $table->string('currency', 3);
            $table->string('country', 2);
            $table->string('recipient_name');
            $table->string('recipient_email')->nullable();
            $table->string('transfer_id')->nullable();
            $table->string('transfer_status')->default('pending');
            $table->decimal('percentage', 5, 2);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['stripe_account_id']);
            $table->index(['country']);
            $table->index(['transfer_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('split_recipients');
    }
};