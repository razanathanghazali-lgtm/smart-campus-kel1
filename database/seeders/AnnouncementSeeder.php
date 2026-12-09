<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $items = [
            ['title' => 'Jadwal UAS ganjil', 'body' => 'Jadwal ujian akhir semester ganjil telah terbit.', 'scope' => 'all', 'published_at' => $now->copy()->subDays(5)],
            ['title' => 'Pemeliharaan lab jaringan', 'body' => 'Lab jaringan ditutup untuk pemeliharaan.', 'scope' => 'all', 'published_at' => $now->copy()->subDays(6)],
            ['title' => 'Beasiswa semester 8', 'body' => 'Pendaftaran beasiswa semester 8 dibuka.', 'scope' => 'all', 'published_at' => $now->copy()->subDays(9)],
            ['title' => 'Libur nasional', 'body' => 'Kampus libur pada hari libur nasional.', 'scope' => 'all', 'published_at' => $now->copy()->subDay()],
        ];

        foreach ($items as $a) {
            DB::table('announcements')->updateOrInsert(['title' => $a['title']], $a + ['updated_at' => $now, 'created_at' => $now]);
        }
    }
}
