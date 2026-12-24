<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('payment_method', 20);
            $table->string('payment_status', 20)->default('unpaid');
            $table->decimal('subtotal', 15, 0);
            $table->decimal('shipping_fee', 15, 0)->default(0);
            $table->decimal('total', 15, 0);
            $table->json('shipping_address');
            $table->string('carrier', 50)->nullable();
            $table->string('tracking_no', 100)->nullable();
            $table->json('status_history')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
