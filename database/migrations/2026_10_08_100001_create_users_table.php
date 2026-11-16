<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->uuid('id')->primary();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->unique();
            $table->string('phone_number', 30)->nullable();
            $table->string('password_hash');
            $table->enum('role', ['user', 'librarian', 'admin'])->default('user');
            $table->enum('status', ['pending', 'active', 'suspended', 'banned', 'inactive'])->default('pending');
            $table->boolean('gdpr_accepted')->default(false);
            $table->timestamp('gdpr_accepted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
