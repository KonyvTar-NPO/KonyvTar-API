<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            // Egy kölcsönzéshez több értesítés tartozhat, ezért kell önálló azonosító
            $table->uuid('id')->primary();
            $table->foreignUuid('borrowing_id')->constrained('borrowings')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('type', ['reminder', 'overdue', 'return_confirmed']);
            $table->enum('channel', ['email', 'sms']);
            $table->timestamp('scheduled_at')->useCurrent();
            $table->timestamp('sent_at')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');

            $table->foreign('type')->references('type')->on('notification_dictionary')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
