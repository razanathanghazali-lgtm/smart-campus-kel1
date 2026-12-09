<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Notification;
use App\Models\Role;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PRD section 13 integration checks I-01..I-09 (I-10 is client-side; verified in browser).
 */
class IntegrationChecksTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private TimeSession $session1;

    private TimeSession $session2;

    private LetterType $activeLetterType;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['code' => 'student', 'name' => 'Mahasiswa']);
        Role::create(['code' => 'lecturer', 'name' => 'Dosen']);
        Role::create(['code' => 'staff', 'name' => 'Tendik']);
        Role::create(['code' => 'admin_office', 'name' => 'Petugas']);
        Role::create(['code' => 'facility_manager', 'name' => 'Pengelola']);
        Role::create(['code' => 'admin', 'name' => 'Admin']);

        $category = FacilityCategory::create(['name' => 'Ruang kelas', 'max_sessions_per_day' => 1, 'requires_approval' => false, 'is_active' => true]);
        $this->facility = Facility::create(['facility_category_id' => $category->id, 'name' => 'R. A.101', 'capacity' => 40, 'is_active' => true]);
        $this->session1 = TimeSession::create(['name' => 'Sesi 1', 'start_time' => '08:00', 'end_time' => '10:00', 'is_active' => true]);
        $this->session2 = TimeSession::create(['name' => 'Sesi 2', 'start_time' => '10:30', 'end_time' => '12:30', 'is_active' => true]);

        $this->activeLetterType = LetterType::create(['code' => 'surat_aktif_kuliah', 'name' => 'Surat Aktif Kuliah', 'requires_active_status' => true, 'is_active' => true]);

        // Book in the future so sessions aren't "started".
        Carbon::setTestNow('2026-12-01 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeStudent(string $nim = '1000000001', string $email = 's@kampus.ac.id'): User
    {
        return User::create([
            'role_id' => Role::where('code', 'student')->value('id'),
            'name' => 'Student', 'email' => $email, 'password' => bcrypt('password'),
            'nim_nip' => $nim, 'academic_status' => 'active', 'is_active' => true,
        ]);
    }

    private function makeRole(string $code, string $email): User
    {
        return User::create([
            'role_id' => Role::where('code', $code)->value('id'),
            'name' => $code, 'email' => $email, 'password' => bcrypt('password'),
            'nim_nip' => null, 'is_active' => true,
        ]);
    }

    private function bookPayload(): array
    {
        return [
            'facility_id' => $this->facility->id,
            'session_id' => $this->session1->id,
            'booking_date' => '2026-12-02',
            'purpose' => 'Kelas',
        ];
    }

    // I-01
    public function test_i01_two_users_same_slot_sequential(): void
    {
        $a = $this->makeStudent('1000000001', 'a@kampus.ac.id');
        $b = $this->makeStudent('1000000002', 'b@kampus.ac.id');

        $r1 = $this->actingAs($a)->postJson('/api/v1/bookings', $this->bookPayload());
        $r1->assertStatus(201);

        $r2 = $this->actingAs($b)->postJson('/api/v1/bookings', $this->bookPayload());
        $r2->assertStatus(409);

        $this->assertSame(1, Booking::where('status', 'approved')->whereNotNull('slot_key')->count());
    }

    // I-02
    public function test_i02_cancel_then_rebook_same_slot(): void
    {
        $a = $this->makeStudent();
        $this->actingAs($a)->postJson('/api/v1/bookings', $this->bookPayload())->assertStatus(201);

        $booking = Booking::firstOrFail();
        $this->actingAs($a)->patchJson('/api/v1/bookings/'.$booking->id.'/cancel', ['cancel_reason' => 'ubah rencana'])->assertOk();

        // Old row still present, cancelled.
        $this->assertSame(1, Booking::count());
        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertNull($booking->slot_key);

        // Rebook same slot succeeds.
        $this->actingAs($a)->postJson('/api/v1/bookings', $this->bookPayload())->assertStatus(201);
        $this->assertSame(2, Booking::count());
    }

    // I-03
    public function test_i03_max_sessions_per_day_category(): void
    {
        $a = $this->makeStudent();
        $this->actingAs($a)->postJson('/api/v1/bookings', $this->bookPayload())->assertStatus(201);

        // second session same facility same day -> 422 (max_sessions_per_day=1)
        $this->actingAs($a)->postJson('/api/v1/bookings', array_merge($this->bookPayload(), ['session_id' => $this->session2->id]))
            ->assertStatus(422);
    }

    // I-04
    public function test_i04_role_forbidden_and_unauthenticated(): void
    {
        $student = $this->makeStudent();

        // No login -> 401
        $this->getJson('/api/v1/users')->assertStatus(401);
        $this->postJson('/api/v1/bookings', $this->bookPayload())->assertStatus(401);

        // Service user calling admin endpoint -> 403
        $this->actingAs($student)->getJson('/api/v1/users')->assertStatus(403);
        $this->actingAs($student)->postJson('/api/v1/academic/sync/1000000001')->assertStatus(403);
    }

    // I-05
    public function test_i05_active_letter_for_nonactive_student_rejected(): void
    {
        // NIM 2222222222 has status "leave" in the mock academic seed.
        $student = $this->makeStudent('2222222222');

        $this->actingAs($student)->postJson('/api/v1/letter-requests', [
            'letter_type_id' => $this->activeLetterType->id,
            'purpose' => 'pengurusan beasiswa',
        ])->assertStatus(201);

        $letter = LetterRequest::firstOrFail();
        $this->assertSame('rejected', $letter->status);
        $this->assertNotNull($letter->reject_reason);
    }

    // I-06
    public function test_i06_academic_api_failure_manual_verification(): void
    {
        // Special slow NIM in the mock client simulates timeout (>5s).
        $student = $this->makeStudent('9999999999');

        $this->actingAs($student)->postJson('/api/v1/letter-requests', [
            'letter_type_id' => $this->activeLetterType->id,
            'purpose' => 'pengurusan beasiswa',
        ])->assertStatus(201);

        $letter = LetterRequest::firstOrFail();
        $this->assertSame('pending', $letter->status); // not rejected
        $this->assertTrue((bool) $letter->manual_verification);
    }

    // I-07
    public function test_i07_complaint_photo_invalid_type_or_too_large(): void
    {
        $student = $this->makeStudent();

        // wrong type
        $this->actingAs($student)->post('/api/v1/complaints', [
            'facility_id' => $this->facility->id,
            'category' => 'electric',
            'description' => 'AC mati',
            'photo' => UploadedFile::fake()->create('evil.exe', 100, 'application/x-msdownload'),
        ])->assertStatus(422);

        // too large (>2MB)
        $this->actingAs($student)->post('/api/v1/complaints', [
            'facility_id' => $this->facility->id,
            'category' => 'electric',
            'description' => 'AC mati',
            'photo' => UploadedFile::fake()->image('foto.jpg', 5000, 5000)->size(3000),
        ])->assertStatus(422);
    }

    // I-08
    public function test_i08_html_in_description_stored_and_escaped(): void
    {
        $student = $this->makeStudent();
        $payload = '<script>alert(1)</script><b>x</b>';

        $this->actingAs($student)->postJson('/api/v1/complaints', [
            'facility_id' => $this->facility->id,
            'category' => 'electric',
            'description' => $payload,
        ])->assertStatus(201);

        $c = Complaint::firstOrFail();
        $this->assertSame($payload, $c->description); // stored as-is
        $this->assertStringNotContainsString('<script>', e($c->description)); // output escaped
        $this->assertStringContainsString('&lt;script&gt;', e($c->description));
    }

    // I-09
    public function test_i09_status_change_one_notification_one_log(): void
    {
        $manager = $this->makeRole('facility_manager', 'm@kampus.ac.id');
        $student = $this->makeStudent();

        $this->actingAs($student)->postJson('/api/v1/bookings', array_merge($this->bookPayload(), [
            'session_id' => $this->session1->id,
        ]))->assertStatus(201);

        // ruang kelas not requires_approval -> approved; create pending complaint instead for status change test
        $notifBefore = Notification::count();
        $logBefore = ActivityLog::count();

        // complaint status change
        $this->actingAs($student)->postJson('/api/v1/complaints', [
            'facility_id' => $this->facility->id, 'category' => 'ac', 'description' => 'dingin',
        ])->assertStatus(201);

        $complaint = Complaint::firstOrFail();
        $notifAfterCreate = Notification::count();

        $this->actingAs($manager)->patchJson('/api/v1/complaints/'.$complaint->id.'/status', [
            'status' => 'in_progress', 'resolution_note' => 'dicek',
        ])->assertOk();

        // exactly one notification + one activity log for the status change
        $this->assertSame($notifAfterCreate + 1, Notification::count());
        $this->assertSame(ActivityLog::where('reference_table', 'complaints')->where('new_status', 'in_progress')->count(), 1);
    }
}
