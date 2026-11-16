<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            // Felhasználónként egyetlen aktív visszaállító token (1 órás érvényesség az alkalmazásban)
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('token')->unique(); // ajánlott: hash-elve tárolni
            $table->timestamp('expires_at')->useCurrent();
            $table->boolean('used')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->primary('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
