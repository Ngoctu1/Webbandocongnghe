<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('brand', 100)->index();
            $table->string('name', 200);
            $table->string('slug', 191)->unique();
            $table->string('thumbnail', 255)->nullable();
            $table->text('description')->nullable();
            $table->json('specs')->nullable();
            $table->unsignedSmallInteger('warranty_months')->default(12);
            $table->tinyInteger('status')->default(0); // 1: đang bán, 0: ẩn
            $table->timestamps();

            $table->index(['category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
