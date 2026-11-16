<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libraries', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('qr_code_token')->unique();
            $table->foreignUuid('admin_user_id')->nullable()
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libraries');
    }
};
