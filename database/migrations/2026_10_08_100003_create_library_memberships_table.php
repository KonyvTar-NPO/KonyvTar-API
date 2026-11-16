<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_memberships', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignUuid('library_id')->constrained('libraries')->cascadeOnUpdate()->cascadeOnDelete();
            // Tagságonkénti státusz (projektleírás: egy könyvtárban felfüggeszthető, a másikban aktív marad)
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'library_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_memberships');
    }
};
