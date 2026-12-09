<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FacultySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $faculties = [
            ['code' => 'FT', 'name' => 'Fakultas Teknik'],
            ['code' => 'FE', 'name' => 'Fakultas Ekonomi'],
            ['code' => 'FI', 'name' => 'Fakultas Ilmu Komputer'],
            ['code' => 'FH', 'name' => 'Fakultas Hukum'],
            ['code' => 'FK', 'name' => 'Fakultas Kedokteran'],
            ['code' => 'FS', 'name' => 'Fakultas Sains'],
            ['code' => 'FB', 'name' => 'Fakultas Bisnis'],
            ['code' => 'FP', 'name' => 'Fakultas Pendidikan'],
        ];

        foreach ($faculties as $f) {
            DB::table('faculties')->updateOrInsert(['code' => $f['code']], $f + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]);
        }

        // A couple of study programs per faculty.
        $facultyIds = DB::table('faculties')->pluck('id', 'code');
        $programs = [
            'FT' => ['Teknik Informatika', 'Teknik Industri', 'Teknik Elektro'],
            'FE' => ['Manajemen', 'Akuntansi', 'Ekonomi'],
            'FI' => ['Sistem Informasi', 'Ilmu Komputer', 'Data Science'],
            'FH' => ['Ilmu Hukum'],
            'FK' => ['Pendidikan Dokter'],
            'FS' => ['Matematika', 'Fisika'],
            'FB' => ['Bisnis Digital'],
            'FP' => ['Pendidikan Guru'],
        ];

        foreach ($programs as $code => $names) {
            $facultyId = $facultyIds[$code] ?? null;
            if ($facultyId === null) {
                continue;
            }
            foreach ($names as $name) {
                DB::table('study_programs')->updateOrInsert(
                    ['faculty_id' => $facultyId, 'code' => substr(strtoupper($name), 0, 30)],
                    ['name' => $name, 'is_active' => true, 'updated_at' => $now, 'created_at' => $now],
                );
            }
        }
    }
}
