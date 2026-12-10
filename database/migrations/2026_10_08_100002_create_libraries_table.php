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

            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libraries');
    }
};
