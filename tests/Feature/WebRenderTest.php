<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'lecturer', 'staff', 'admin_office', 'facility_manager', 'admin'] as $code) {
            Role::create(['code' => $code, 'name' => $code]);
        }
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'role_id' => Role::where('code', $role)->value('id'),
            'name' => 'Test', 'email' => $role.'@kampus.ac.id', 'password' => bcrypt('password'),
            'nim_nip' => null, 'is_active' => true,
        ]);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Daftar akun');
    }

    public function test_dashboard_requires_auth(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_service_user_dashboard_renders(): void
    {
        $this->actingAs($this->makeUser('student'))->get('/dashboard')->assertOk()->assertSee('Beranda');
    }

    public function test_admin_dashboard_and_users_render(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk()->assertSee('Pengguna dan Peran');
        $this->actingAs($admin)->get('/admin/impor')->assertOk();
    }

    public function test_facility_manager_pages_render(): void
    {
        $m = $this->makeUser('facility_manager');
        $this->actingAs($m)->get('/antrean/pemesanan')->assertOk();
        $this->actingAs($m)->get('/admin/ruang')->assertOk();
        $this->actingAs($m)->get('/admin/laporan')->assertOk();
    }

    public function test_role_forbidden_403(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($student)->get('/antrean/surat')->assertForbidden();
    }

    public function test_service_user_pages_render(): void
    {
        $u = $this->makeUser('student');
        $this->actingAs($u)->get('/surat')->assertOk();
        $this->actingAs($u)->get('/pemesanan')->assertOk();
        $this->actingAs($u)->get('/pemesanan/riwayat')->assertOk();
        $this->actingAs($u)->get('/pengaduan')->assertOk();
        $this->actingAs($u)->get('/pengumuman')->assertOk();
        $this->actingAs($u)->get('/notifikasi')->assertOk();
        $this->actingAs($u)->get('/profil')->assertOk();
    }

    public function test_announcements_manage_for_admin_office(): void
    {
        $a = $this->makeUser('admin_office');
        $this->actingAs($a)->get('/antrean/surat')->assertOk();
        $this->actingAs($a)->get('/pengumuman/kelola')->assertOk();
    }
}
