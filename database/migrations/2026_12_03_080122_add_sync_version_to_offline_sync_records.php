<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['books', 'book_copies', 'borrowings'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('sync_version')->default(1);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['books', 'book_copies', 'borrowings'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('sync_version');
            });
        }
    }
};
