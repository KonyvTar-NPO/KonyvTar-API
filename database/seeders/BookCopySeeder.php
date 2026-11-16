<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookCopySeeder extends Seeder
{
    /**
     * Leltári számok: MG-xxxx (Mintagimnázium), VK-xxxx (Városi Könyvtár).
     * Az inventory_code rendszerszinten egyedi, ezért kell az előtag.
     */
    public function run(): void
    {
        $lib1 = DB::table('libraries')->where('name', 'Mintagimnázium Könyvtára')->value('id');
        $lib2 = DB::table('libraries')->where('name', 'Mintaváros Városi Könyvtár')->value('id');
        $isbns = DB::table('books')->orderBy('isbn')->pluck('isbn')->values();

        $copies = [];

        // Iskolai könyvtár: az első 6 címből 2-2, a többiből 1-1 példány
        $n = 0;
        foreach ($isbns as $i => $isbn) {
            for ($c = 0; $c < ($i < 6 ? 2 : 1); $c++) {
                $n++;
                $copies[] = [
                    'inventory_code' => sprintf('MG-%04d', $n),
                    'isbn' => $isbn,
                    'library_id' => $lib1,
                    'book_condition' => 'good',
                    'book_status' => 'available',
                ];
            }
        }

        // Változatosság: egy sérült és egy használhatatlan példány
        $copies[2]['book_condition'] = 'damaged';                 // MG-0003
        $last = array_key_last($copies);
        $copies[$last]['book_condition'] = 'unusable';
        $copies[$last]['book_status'] = 'unavailable';

        // Városi könyvtár: az első 8 címből 1-1 példány
        foreach ($isbns->take(8) as $i => $isbn) {
            $copies[] = [
                'inventory_code' => sprintf('VK-%04d', $i + 1),
                'isbn' => $isbn,
                'library_id' => $lib2,
                'book_condition' => 'good',
                'book_status' => 'available',
            ];
        }

        DB::table('book_copies')->insert($copies);
    }
}
