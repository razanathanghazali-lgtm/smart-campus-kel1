<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $types = [
            ['code' => 'surat_aktif_kuliah', 'name' => 'Surat Aktif Kuliah', 'requires_active_status' => true],
            ['code' => 'surat_keterangan', 'name' => 'Surat Keterangan', 'requires_active_status' => false],
        ];

        foreach ($types as $t) {
            DB::table('letter_types')->updateOrInsert(
                ['code' => $t['code']],
                $t + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
