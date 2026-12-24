<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 15, 0);
            $table->string('status', 20)->default('pending');
            $table->string('gateway_order_id', 64)->nullable()->unique();
            $table->string('request_id', 64)->nullable();
            $table->string('transaction_id', 64)->nullable()->unique();
            $table->integer('result_code')->nullable();
            $table->string('message', 255)->nullable();
            $table->text('pay_url')->nullable();
            $table->json('raw_response')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
