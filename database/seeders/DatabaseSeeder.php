<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Futtatás: php artisan migrate:fresh --seed
     * (a seederek friss adatbázist feltételeznek, kivéve a NotificationDictionarySeeder-t)
     */
    public function run(): void
    {
        $this->call([
            NotificationDictionarySeeder::class,
            UserSeeder::class,
            LibrarySeeder::class,
            GenreSeeder::class,
            CatalogSeeder::class,
            BookCopySeeder::class,
            BorrowingSeeder::class,
        ]);
    }
}
