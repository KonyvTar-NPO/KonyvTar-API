<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            // Leltári szám: az ERD szerint ez a példány azonosítója (rendszerszinten egyedi!)
            $table->string('inventory_code', 50)->primary();
            $table->string('isbn', 20);
            $table->foreignUuid('library_id')->constrained('libraries')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('book_condition', ['good', 'damaged', 'unusable'])->default('good');
            $table->enum('book_status', ['available', 'borrowed', 'unavailable'])->default('available');

            $table->foreign('isbn')->references('isbn')->on('books')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['library_id', 'book_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
