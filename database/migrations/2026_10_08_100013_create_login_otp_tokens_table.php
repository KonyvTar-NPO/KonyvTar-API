<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_otp_tokens', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            // Felhasználónként egyetlen aktív belépési kód (új kód felülírja a régit)
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('token'); // ajánlott: hash-elve tárolni
            $table->boolean('used')->default(false);
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->primary('user_id');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_otp_tokens');
    }
};
