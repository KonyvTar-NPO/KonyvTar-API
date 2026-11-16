<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationDictionarySeeder extends Seeder
{
    /** Alapadat (production-ben is szükséges), többször futtatható. */
    public function run(): void
    {
        DB::table('notification_dictionary')->upsert([
            [
                'type' => 'reminder',
                'message' => 'Kedves {name}! Emlékeztetünk, hogy a(z) „{title}” című könyv visszavitelének határideje {due_date}. Kérjük, hozd vissza időben a(z) {library} könyvtárba.',
            ],
            [
                'type' => 'overdue',
                'message' => 'Kedves {name}! A(z) „{title}” című könyv visszavitelének határideje ({due_date}) lejárt. Kérjük, mielőbb hozd vissza a(z) {library} könyvtárba.',
            ],
            [
                'type' => 'return_confirmed',
                'message' => 'Kedves {name}! Köszönjük, a(z) „{title}” című könyv visszavételét rögzítettük ({returned_at}).',
            ],
        ], ['type'], ['message']);
    }
}
