<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Time sessions (PRD 10.5): Sesi 1 08.00-10.00; Sesi 2 10.30-12.30; Sesi 3 13.00-15.00.
        $sessions = [
            ['name' => 'Sesi 1', 'start_time' => '08:00', 'end_time' => '10:00'],
            ['name' => 'Sesi 2', 'start_time' => '10:30', 'end_time' => '12:30'],
            ['name' => 'Sesi 3', 'start_time' => '13:00', 'end_time' => '15:00'],
        ];
        foreach ($sessions as $s) {
            DB::table('time_sessions')->updateOrInsert(['name' => $s['name']], $s + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]);
        }

        // Categories (PRD 10.5).
        $categories = [
            ['name' => 'Ruang kelas', 'max_sessions_per_day' => 1, 'requires_approval' => true],
            ['name' => 'Laboratorium', 'max_sessions_per_day' => 3, 'requires_approval' => true],
            ['name' => 'Ruang diskusi', 'max_sessions_per_day' => 1, 'requires_approval' => false],
        ];
        foreach ($categories as $c) {
            DB::table('facility_categories')->updateOrInsert(['name' => $c['name']], $c + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]);
        }

        $kelasId = DB::table('facility_categories')->where('name', 'Ruang kelas')->value('id');
        $labId = DB::table('facility_categories')->where('name', 'Laboratorium')->value('id');
        $diskusiId = DB::table('facility_categories')->where('name', 'Ruang diskusi')->value('id');

        $facilities = [
            ['facility_category_id' => $kelasId, 'name' => 'Ruang Kelas A.101', 'location' => 'Gedung A lt.1', 'capacity' => 40],
            ['facility_category_id' => $kelasId, 'name' => 'Ruang Kelas B.201', 'location' => 'Gedung B lt.2', 'capacity' => 35],
            ['facility_category_id' => $kelasId, 'name' => 'Ruang Kelas C.301', 'location' => 'Gedung C lt.3', 'capacity' => 45],
            ['facility_category_id' => $labId, 'name' => 'Lab Jaringan', 'location' => 'Gedung Teknik', 'capacity' => 30],
            ['facility_category_id' => $labId, 'name' => 'Lab Basis Data', 'location' => 'Gedung Teknik', 'capacity' => 30],
            ['facility_category_id' => $labId, 'name' => 'Lab Multimedia', 'location' => 'Gedung Teknik', 'capacity' => 24],
            ['facility_category_id' => $labId, 'name' => 'Lab Komputasi', 'location' => 'Gedung Teknik', 'capacity' => 20],
            ['facility_category_id' => $diskusiId, 'name' => 'R. Diskusi 1', 'location' => 'Perpustakaan', 'capacity' => 8],
            ['facility_category_id' => $diskusiId, 'name' => 'R. Diskusi 2', 'location' => 'Perpustakaan', 'capacity' => 8],
        ];

        foreach ($facilities as $f) {
            DB::table('facilities')->updateOrInsert(
                ['name' => $f['name']],
                $f + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
