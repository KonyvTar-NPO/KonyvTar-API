<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            // Az ISBN az elsődleges kulcs (string: kötőjel / "X" ellenőrző karakter miatt)
            $table->string('isbn', 20)->primary();
            $table->string('title', 500)->index();
            $table->foreignUuid('author_id')->nullable()
                ->constrained('authors')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('publisher_id')->nullable()
                ->constrained('publishers')->cascadeOnUpdate()->nullOnDelete();
            $table->year('publication_year')->nullable();
            $table->foreignUuid('genre_id')->nullable()
                ->constrained('genres')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
