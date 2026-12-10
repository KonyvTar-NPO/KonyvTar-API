<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Regény',
            'Ifjúsági regény',
            'Történelmi regény',
            'Dráma',
            'Mesés regény',
            'Elbeszélő költemény',
        ];
        $existingNames = Genre::query()->pluck('genre')->all();

        foreach ($names as $name) {
            if (! in_array($name, $existingNames, true)) {
                Genre::create(['genre' => $name]);
                $existingNames[] = $name;
            }
        }
    }
}
