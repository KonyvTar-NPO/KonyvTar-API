<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $userId = fn (string $email) => DB::table('users')->where('email', $email)->value('id');

        $lib1 = (string) Str::uuid();
        $lib2 = (string) Str::uuid();

        DB::table('libraries')->insert([
            [
                'id' => $lib1,
                'name' => 'Mintagimnázium Könyvtára',
                'address' => '1111 Budapest, Minta utca 1.',
                'qr_code_token' => Str::random(48),
                'admin_user_id' => $userId('konyvtaros1@konyvtar.test'),
            ],
            [
                'id' => $lib2,
                'name' => 'Mintaváros Városi Könyvtár',
                'address' => '1112 Budapest, Példa tér 5.',
                'qr_code_token' => Str::random(48),
                'admin_user_id' => $userId('konyvtaros2@konyvtar.test'),
            ],
        ]);

        // [olvasó sorszáma, könyvtár, tagság státusza]
        $memberships = [
            [1, $lib1, 'active'], [2, $lib1, 'active'], [3, $lib1, 'active'],
            [4, $lib1, 'suspended'], [5, $lib1, 'active'], [6, $lib1, 'active'],
            // egy olvasó több könyvtárnak is tagja lehet
            [1, $lib2, 'active'], [2, $lib2, 'active'],
        ];

        $now = now();
        DB::table('library_memberships')->insert(array_map(fn ($m) => [
            'id' => (string) Str::uuid(),
            'user_id' => $userId("olvaso{$m[0]}@konyvtar.test"),
            'library_id' => $m[1],
            'status' => $m[2],
            'created_at' => $now,
        ], $memberships));
    }
}
