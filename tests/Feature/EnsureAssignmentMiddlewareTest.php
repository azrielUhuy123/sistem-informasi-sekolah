<?php

namespace Tests\Feature;

use App\Models\DataKepegawaian;
use App\Models\Guru;
use App\Models\Penugasan;
use App\Models\PenugasanItem;
use App\Models\PenugasanMenu;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnsureAssignmentMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_helpers_check_jabatan_and_published_penugasan_with_an_active_year(): void
    {
        $activeYear = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $previousYear = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Genap',
            'status' => 'selesai',
        ]);
        $user = $this->userWithJabatan('Guru');
        $oldAssignment = Penugasan::create([
            'data_kepegawaian_id' => $user->pegawai_id,
            'tahun_ajaran_id' => $previousYear->id,
            'status' => 'active',
            'published_at' => now(),
        ]);
        PenugasanItem::create([
            'penugasan_id' => $oldAssignment->id,
            'type' => 'ppdb',
        ]);
        $assignment = Penugasan::create([
            'data_kepegawaian_id' => $user->pegawai_id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'active',
            'published_at' => now(),
        ]);
        PenugasanItem::create([
            'penugasan_id' => $assignment->id,
            'type' => 'operator',
        ]);

        $this->assertTrue($user->hasJabatan('Guru'));
        $this->assertTrue($user->hasJabatan(['Guru', 'Kepala Sekolah']));
        $this->assertFalse($user->hasJabatan('operator'));
        $this->assertTrue($user->hasPenugasan('operator'));
        $this->assertFalse($user->hasPenugasan('ppdb'));

        TahunAjaran::query()->update(['status' => 'selesai']);

        $this->assertFalse($user->hasPenugasan('operator'));
    }

    public function test_penugasan_middleware_denies_missing_assignment_and_syncs_session(): void
    {
        TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $user = $this->userWithJabatan('Guru');
        $assignment = Penugasan::create([
            'data_kepegawaian_id' => $user->pegawai_id,
            'tahun_ajaran_id' => TahunAjaran::current()->id,
            'status' => 'active',
            'published_at' => now(),
        ]);
        PenugasanItem::create([
            'penugasan_id' => $assignment->id,
            'type' => 'operator',
        ]);

        Route::middleware(['web', 'auth', 'penugasan:operator'])
            ->get('/kepsek/__test-penugasan-context', fn () => response('ok'));

        $this->actingAs($user)
            ->withSession(['active_penugasan' => 'wali'])
            ->get('/kepsek/__test-penugasan-context')
            ->assertOk()
            ->assertSessionHas('active_penugasan', 'operator');

        $withoutAssignment = $this->userWithJabatan('Guru');

        $this->actingAs($withoutAssignment)
            ->get('/kepsek/__test-penugasan-context')
            ->assertForbidden();
    }

    public function test_jabatan_middleware_requires_exact_employee_jabatan(): void
    {
        Route::middleware(['web', 'auth', 'jabatan:Guru'])
            ->get('/kepsek/__test-jabatan', fn () => response('ok'));

        $guru = $this->userWithJabatan('Guru');
        $operator = $this->userWithJabatan('Operator Sekolah');

        $this->actingAs($guru)
            ->get('/kepsek/__test-jabatan')
            ->assertOk();

        $this->actingAs($operator)
            ->get('/kepsek/__test-jabatan')
            ->assertForbidden();
    }

    public function test_publishing_assignment_stores_the_active_year(): void
    {
        $year = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $employee = DataKepegawaian::create(['nama' => 'Assignment Publish Test']);
        Guru::create(['data_kepegawaian_id' => $employee->id]);
        User::factory()->create([
            'pegawai_id' => $employee->id,
            'role' => 'guru',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);
        $adminEmployee = DataKepegawaian::create([
            'nama' => 'Kepala Sekolah Assignment Publish Test',
            'jabatan' => 'Kepala Sekolah',
        ]);
        $admin = User::factory()->create([
            'pegawai_id' => $adminEmployee->id,
            'role' => 'superadmin',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);
        $assignment = Penugasan::create([
            'data_kepegawaian_id' => $employee->id,
            'status' => 'draft',
        ]);
        $item = PenugasanItem::create([
            'penugasan_id' => $assignment->id,
            'type' => 'operator',
        ]);
        PenugasanMenu::create([
            'penugasan_item_id' => $item->id,
            'menu_key' => 'operator.dashboard',
        ]);

        $this->actingAs($admin)
            ->postJson(route('kepsek.manajemen-penugasan.publish'), ['ids' => [$assignment->id]])
            ->assertOk();

        $this->assertDatabaseHas('penugasans', [
            'id' => $assignment->id,
            'tahun_ajaran_id' => $year->id,
            'status' => 'active',
        ]);
    }

    private function userWithJabatan(string $jabatan): User
    {
        $employee = DataKepegawaian::create([
            'nama' => 'Middleware Test '.$jabatan,
            'jabatan' => $jabatan,
        ]);

        return User::factory()->create([
            'pegawai_id' => $employee->id,
        ]);
    }
}
