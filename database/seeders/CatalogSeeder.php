<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Szerzők, kiadók, könyvek és a szerző-könyv kapcsolatok.
 * A kiadó- és évszám-adatok, valamint az ISBN-ek MINTAADATOK
 * (az ISBN-ek formailag helyesek, de nem valós kiadványokhoz tartoznak).
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $publishers = [];
        foreach (['Móra Kiadó', 'Európa Kiadó', 'Magvető Kiadó', 'Osiris Kiadó'] as $name) {
            $publishers[$name] = (string) Str::uuid();
            DB::table('publishers')->insert(['id' => $publishers[$name], 'name' => $name]);
        }

        $authors = [];
        foreach ([
            'Gárdonyi Géza', 'Molnár Ferenc', 'Madách Imre', 'Arany János', 'Móricz Zsigmond',
            'Szabó Magda', 'Jókai Mór', 'Móra Ferenc', 'Mikszáth Kálmán', 'Fekete István',
            'Antoine de Saint-Exupéry',
        ] as $name) {
            $authors[$name] = (string) Str::uuid();
            DB::table('authors')->insert(['id' => $authors[$name], 'name' => $name]);
        }

        // [cím, szerző, kiadó, év, műfaj, ISBN első 12 számjegye]
        $books = [
            ['Egri csillagok',           'Gárdonyi Géza',  'Móra Kiadó',    2019, 'Történelmi regény',    '978963100001'],
            ['A Pál utcai fiúk',         'Molnár Ferenc',  'Móra Kiadó',    2018, 'Ifjúsági regény',      '978963100002'],
            ['Az ember tragédiája',      'Madách Imre',    'Osiris Kiadó',  2016, 'Dráma',                '978963100003'],
            ['Toldi',                    'Arany János',    'Osiris Kiadó',  2015, 'Elbeszélő költemény',  '978963100004'],
            ['Légy jó mindhalálig',      'Móricz Zsigmond', 'Móra Kiadó',   2017, 'Regény',               '978963100005'],
            ['Abigél',                   'Szabó Magda',    'Magvető Kiadó', 2020, 'Ifjúsági regény',      '978963100006'],
            ['Az arany ember',           'Jókai Mór',      'Osiris Kiadó',  2014, 'Regény',               '978963100007'],
            ['Kincskereső kisködmön',    'Móra Ferenc',    'Móra Kiadó',    2019, 'Ifjúsági regény',      '978963100008'],
            ['A kőszívű ember fiai',     'Jókai Mór',      'Osiris Kiadó',  2013, 'Történelmi regény',    '978963100009'],
            ['Szent Péter esernyője',    'Mikszáth Kálmán', 'Osiris Kiadó', 2016, 'Regény',               '978963100010'],
            ['Tüskevár',                 'Fekete István',  'Móra Kiadó',    2021, 'Ifjúsági regény',      '978963100011'],
            ['Vuk',                      'Fekete István',  'Móra Kiadó',    2021, 'Ifjúsági regény',      '978963100012'],
            ['A kis herceg',             'Antoine de Saint-Exupéry', 'Európa Kiadó', 2018, 'Mesés regény', '978963100013'],
        ];

        $genres = [];
        foreach (DB::table('genres')->get(['id', 'name']) as $genre) {
            $genres[base64_encode($genre->name)] = $genre->id;
        }

        foreach ($books as [$title, $author, $publisher, $year, $genre, $prefix]) {
            $isbn = $this->isbn13($prefix);

            DB::table('books')->insert([
                'isbn' => $isbn,
                'title' => $title,
                'author_id' => $authors[$author],
                'publisher_id' => $publishers[$publisher],
                'publication_year' => $year,
                'genre_id' => $genres[base64_encode($genre)],
                'created_at' => now(),
            ]);

            DB::table('authors_books')->insert([
                'author_id' => $authors[$author],
                'book_isbn' => $isbn,
            ]);
        }
    }

    /** ISBN-13: 12 számjegy + ellenőrző számjegy. */
    private function isbn13(string $first12): string
    {
        $sum = 0;
        foreach (str_split($first12) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return $first12.((10 - $sum % 10) % 10);
    }
}
