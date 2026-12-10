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
            // [keresztnév, vezetéknév, e-mail, státusz, telefon]
            ['Admin',   'Rendszergazda', 'admin@konyvtar.test',       'active',    null],
            ['Katalin', 'Szabó',         'konyvtaros1@konyvtar.test', 'active',    '+36301234567'],
            ['Péter',   'Horváth',       'konyvtaros2@konyvtar.test', 'active',    null],
            ['Anna',    'Nagy',          'olvaso1@konyvtar.test',     'active',    '+36201111111'],
            ['Bence',   'Kovács',        'olvaso2@konyvtar.test',     'active',    null],
            ['Csilla',  'Tóth',          'olvaso3@konyvtar.test',     'active',    '+36202222222'],
            ['Dávid',   'Varga',         'olvaso4@konyvtar.test',     'suspended', null],
            ['Eszter',  'Kiss',          'olvaso5@konyvtar.test',     'active',    null],
            ['Fruzsina', 'Molnár',       'olvaso6@konyvtar.test',     'pending',   null],
        ];

        $rows = array_map(fn ($u) => [
            'id' => (string) Str::uuid(),
            'first_name' => $u[0],
            'last_name' => $u[1],
            'email' => $u[2],
            'phone_number' => $u[4],
            'password_hash' => $passwordHash,
            'status' => $u[3],
            'gdpr_accepted' => true,
            'gdpr_accepted_at' => $now,
            'created_at' => $now,
        ], $users);

        DB::table('users')->insert($rows);
    }
}
