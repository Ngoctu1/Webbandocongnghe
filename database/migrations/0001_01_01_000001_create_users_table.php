<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20)->default('customer')->index(); // customer, staff, manager
            $table->string('full_name', 150);
            $table->string('email', 191)->unique();
            $table->string('phone', 20)->unique();
            $table->string('password', 255);
            $table->json('default_address')->nullable(); // {receiver_name, phone, province, ward, street}
            $table->tinyInteger('status')->default(1);   // 1: hoạt động, 0: khóa
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
