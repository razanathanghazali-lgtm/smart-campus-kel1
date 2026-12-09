<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (Roles::all() as $code) {
            DB::table('roles')->updateOrInsert(
                ['code' => $code],
                ['name' => Roles::label($code), 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
