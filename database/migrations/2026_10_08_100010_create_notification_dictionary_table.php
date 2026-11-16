<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_dictionary', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->enum('type', ['reminder', 'overdue', 'return_confirmed'])->primary();
            $table->text('message');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_dictionary');
    }
};
