<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors_books', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->foreignUuid('author_id')->constrained('authors')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('book_isbn', 20);

            $table->primary(['author_id', 'book_isbn']);
            $table->foreign('book_isbn')->references('isbn')->on('books')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authors_books');
    }
};
