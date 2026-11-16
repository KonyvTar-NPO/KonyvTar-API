<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Kölcsönzések és a hozzájuk tartozó értesítések (a mai naphoz viszonyítva). */
class BorrowingSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        $userId = fn (int $n) => DB::table('users')->where('email', "olvaso{$n}@konyvtar.test")->value('id');
        $lib1 = DB::table('libraries')->where('name', 'Mintagimnázium Könyvtára')->value('id');
        $lib2 = DB::table('libraries')->where('name', 'Mintaváros Városi Könyvtár')->value('id');
        $librarian1 = DB::table('users')->where('email', 'konyvtaros1@konyvtar.test')->value('id');
        $librarian2 = DB::table('users')->where('email', 'konyvtaros2@konyvtar.test')->value('id');

        // [olvasó, leltári szám, ennyi napja kölcsönözte, kölcsönzési idő (nap), ennyi napja hozta vissza, státusz]
        $loans = [
            [1, 'MG-0001',  5, 21, null, 'active'],    // határidő 16 nap múlva
            [2, 'MG-0004', 18, 21, null, 'active'],    // határidő 3 nap múlva
            [3, 'MG-0007', 40, 21, null, 'overdue'],   // 19 napja lejárt
            [4, 'MG-0009', 35, 21, null, 'overdue'],   // 14 napja lejárt (felfüggesztett olvasó)
            [1, 'MG-0011', 60, 21, 45,   'returned'],  // időben visszahozva
            [5, 'MG-0013', 30, 21, 12,   'returned'],  // késve visszahozva
            [2, 'VK-0002', 10, 28, null, 'active'],    // városi könyvtár
        ];

        foreach ($loans as [$reader, $code, $daysAgo, $loanDays, $returnedAgo, $status]) {
            $isCity = str_starts_with($code, 'VK');
            $borrowedAt = $today->copy()->subDays($daysAgo);
            $dueDate = $borrowedAt->copy()->addDays($loanDays);
            $returnedAt = $returnedAgo !== null ? $today->copy()->subDays($returnedAgo) : null;
            $id = (string) Str::uuid();

            DB::table('borrowings')->insert([
                'id' => $id,
                'inventory_code' => $code,
                'user_id' => $userId($reader),
                'library_id' => $isCity ? $lib2 : $lib1,
                'librarian_id' => $isCity ? $librarian2 : $librarian1,
                'borrowed_at' => $borrowedAt->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'returned_at' => $returnedAt?->toDateString(),
                'status' => $status,
                'notify_by_email' => true,
            ]);

            // A példány státusza kövesse a kölcsönzést
            if ($status !== 'returned') {
                DB::table('book_copies')->where('inventory_code', $code)->update(['book_status' => 'borrowed']);
            }

            // Értesítések
            if ($status === 'active') {
                $this->notify($id, 'reminder', $dueDate->copy()->subDays(2)->setTime(8, 0));
            } elseif ($status === 'overdue') {
                $this->notify($id, 'reminder', $dueDate->copy()->subDays(2)->setTime(8, 0));
                $this->notify($id, 'overdue', $dueDate->copy()->addDay()->setTime(8, 0));
            } else {
                $this->notify($id, 'return_confirmed', $returnedAt->copy()->setTime(12, 0));
            }
        }
    }

    /** Múltbeli időpont => már elküldött, jövőbeli => függőben lévő értesítés. */
    private function notify(string $borrowingId, string $type, Carbon $scheduledAt): void
    {
        $sent = $scheduledAt->isPast();

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'borrowing_id' => $borrowingId,
            'type' => $type,
            'channel' => 'email',
            'scheduled_at' => $scheduledAt,
            'sent_at' => $sent ? $scheduledAt : null,
            'status' => $sent ? 'sent' : 'pending',
        ]);
    }
}
