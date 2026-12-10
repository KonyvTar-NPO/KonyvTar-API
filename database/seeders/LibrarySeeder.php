<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $userId = fn (string $email) => DB::table('users')->where('email', $email)->value('id');

        $lib1 = DB::table('libraries')->insertGetId([
            'name' => 'Mintagimnázium Könyvtára',
            'address' => '1111 Budapest, Minta utca 1.',
        ]);
        $lib2 = DB::table('libraries')->insertGetId([
            'name' => 'Mintaváros Városi Könyvtár',
            'address' => '1112 Budapest, Példa tér 5.',
        ]);

        // [olvasó sorszáma, könyvtár]
        $memberships = [
            [1, $lib1], [2, $lib1], [3, $lib1], [4, $lib1], [5, $lib1], [6, $lib1],
            // egy olvasó több könyvtárnak is tagja lehet
            [1, $lib2], [2, $lib2],
        ];

        $now = now();
        $rows = array_map(fn ($m) => [
            'user_id' => $userId("olvaso{$m[0]}@konyvtar.test"),
            'library_id' => $m[1],
            'role' => UserRole::User->value,
            'created_at' => $now,
        ], $memberships);
        $rows[] = ['user_id' => $userId('admin@konyvtar.test'), 'library_id' => $lib1, 'role' => UserRole::Admin->value, 'created_at' => $now];
        $rows[] = ['user_id' => $userId('admin@konyvtar.test'), 'library_id' => $lib2, 'role' => UserRole::Admin->value, 'created_at' => $now];
        $rows[] = ['user_id' => $userId('konyvtaros1@konyvtar.test'), 'library_id' => $lib1, 'role' => UserRole::Librarian->value, 'created_at' => $now];
        $rows[] = ['user_id' => $userId('konyvtaros2@konyvtar.test'), 'library_id' => $lib2, 'role' => UserRole::Librarian->value, 'created_at' => $now];
        DB::table('library_memberships')->insert($rows);
    }
}
