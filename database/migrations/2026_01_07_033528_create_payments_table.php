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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->comment('It is create order response');
            $table->string('payment_id')->nullable()->comment('It is come for checkout response');
            $table->string('signature')->nullable()->comment('It is come for checkout response');
            $table->integer('amount');
            $table->string('currency')->default('INR');
            $table->enum('status', ['created', 'pending', 'captured', 'failed'])->default('created');
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
