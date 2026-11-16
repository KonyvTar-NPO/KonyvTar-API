<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /** Minden teszt felhasználó jelszava: Jelszo123! */
    public function run(): void
    {
        $passwordHash = Hash::make('Jelszo123!');
        $now = now();

        $users = [
            // [keresztnév, vezetéknév, e-mail, szerepkör, státusz, telefon]
            ['Admin',   'Rendszergazda', 'admin@konyvtar.test',       'admin',     'active',    null],
            ['Katalin', 'Szabó',         'konyvtaros1@konyvtar.test', 'librarian', 'active',    '+36301234567'],
            ['Péter',   'Horváth',       'konyvtaros2@konyvtar.test', 'librarian', 'active',    null],
            ['Anna',    'Nagy',          'olvaso1@konyvtar.test',     'user',      'active',    '+36201111111'],
            ['Bence',   'Kovács',        'olvaso2@konyvtar.test',     'user',      'active',    null],
            ['Csilla',  'Tóth',          'olvaso3@konyvtar.test',     'user',      'active',    '+36202222222'],
            ['Dávid',   'Varga',         'olvaso4@konyvtar.test',     'user',      'suspended', null], // lejárt kölcsönzés miatt
            ['Eszter',  'Kiss',          'olvaso5@konyvtar.test',     'user',      'active',    null],
            ['Fruzsina', 'Molnár',       'olvaso6@konyvtar.test',     'user',      'pending',   null], // e-mail még nincs hitelesítve
        ];

        $rows = array_map(fn ($u) => [
            'id' => (string) Str::uuid(),
            'first_name' => $u[0],
            'last_name' => $u[1],
            'email' => $u[2],
            'phone_number' => $u[5],
            'password_hash' => $passwordHash,
            'role' => $u[3],
            'status' => $u[4],
            'gdpr_accepted' => true,
            'gdpr_accepted_at' => $now,
            'created_at' => $now,
        ], $users);

        DB::table('users')->insert($rows);
    }
}
