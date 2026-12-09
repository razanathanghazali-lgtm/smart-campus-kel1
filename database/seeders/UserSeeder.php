<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $hash = Hash::make('password');
        $roleIds = DB::table('roles')->pluck('id', 'code');
        $facultyIds = DB::table('faculties')->pluck('id')->all();
        $programsByFaculty = DB::table('study_programs')->get(['id', 'faculty_id'])
            ->groupBy('faculty_id')->map(fn ($g) => $g->pluck('id')->all());

        // One demo account per role (PRD 10.5).
        $demo = [
            [Roles::STUDENT, 'Mahasiswa Demo', 'student@kampus.ac.id', '1000000001', 'active'],
            [Roles::LECTURER, 'Dosen Demo', 'lecturer@kampus.ac.id', '1000000002', 'active'],
            [Roles::STAFF, 'Tendik Demo', 'staff@kampus.ac.id', '1000000003', null],
            [Roles::ADMIN_OFFICE, 'Petugas Administrasi', 'admin_office@kampus.ac.id', '1000000004', null],
            [Roles::FACILITY_MANAGER, 'Pengelola Fasilitas', 'facility_manager@kampus.ac.id', '1000000005', null],
            [Roles::ADMIN, 'Administrator', 'admin@kampus.ac.id', '1000000006', null],
        ];

        foreach ($demo as [$role, $name, $email, $nim, $academic]) {
            DB::table('users')->updateOrInsert(
                ['email' => $email],
                [
                    'role_id' => $roleIds[$role],
                    'faculty_id' => $facultyIds[0] ?? null,
                    'study_program_id' => null,
                    'name' => $name,
                    'password' => $hash,
                    'nim_nip' => $nim,
                    'nim_legacy' => null,
                    'academic_status' => $academic,
                    'is_active' => true,
                    'last_login_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        // Fill study program for student demo if available.
        if (! empty($facultyIds)) {
            $firstFaculty = $facultyIds[0];
            $program = DB::table('study_programs')->where('faculty_id', $firstFaculty)->value('id');
            DB::table('users')->where('email', 'student@kampus.ac.id')->update(['study_program_id' => $program]);
        }

        // Dummy simulation users (NFR-5: ~12.000 users). Bulk insert in chunks.
        $target = (int) config('campus.seed.dummy_user_count', 12000);
        $existing = DB::table('users')->count();
        $toCreate = max(0, $target - $existing);

        if ($toCreate > 0) {
            $roleStudent = $roleIds[Roles::STUDENT];
            $n = 1;
            $chunk = [];

            for ($i = 0; $i < $toCreate; $i++) {
                $nim = '1'.str_pad((string) (10000000 + $n), 9, '0', STR_PAD_LEFT);
                // skip collisions with demo NIMs
                if (in_array($nim, ['1000000001', '1000000002', '1000000003', '1000000004', '1000000005', '1000000006'], true)) {
                    $n++;
                    $i--;

                    continue;
                }

                $facultyId = $facultyIds === [] ? null : $facultyIds[$n % count($facultyIds)];
                $programId = null;
                if ($facultyId !== null) {
                    $options = $programsByFaculty[$facultyId] ?? [];
                    $programId = $options === [] ? null : $options[$n % count($options)];
                }

                $chunk[] = [
                    'role_id' => $roleStudent,
                    'faculty_id' => $facultyId,
                    'study_program_id' => $programId,
                    'name' => 'Mahasiswa '.$n,
                    'email' => 'mhs'.$n.'@kampus.ac.id',
                    'password' => $hash,
                    'nim_nip' => $nim,
                    'nim_legacy' => null,
                    'academic_status' => 'active',
                    'is_active' => true,
                    'last_login_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($chunk) >= 500) {
                    DB::table('users')->insert($chunk);
                    $chunk = [];
                }
                $n++;
            }

            if ($chunk !== []) {
                DB::table('users')->insert($chunk);
            }
        }
    }
}
