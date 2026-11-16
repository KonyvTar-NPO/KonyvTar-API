<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowings', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_hu_0900_ai_ci';

            $table->uuid('id')->primary();
            $table->string('inventory_code', 50);
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('library_id')->constrained('libraries')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('librarian_id')->nullable()
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->date('borrowed_at');
            $table->date('due_date');
            $table->date('returned_at')->nullable();
            $table->enum('status', ['active', 'returned', 'overdue', 'lost'])->default('active');
            $table->boolean('notify_by_email')->default(true);

            $table->foreign('inventory_code')->references('inventory_code')->on('book_copies')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['library_id', 'status', 'due_date']);
            $table->index('inventory_code');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE borrowings ADD CONSTRAINT chk_borrowings_dates CHECK (due_date >= borrowed_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowings');
    }
};
