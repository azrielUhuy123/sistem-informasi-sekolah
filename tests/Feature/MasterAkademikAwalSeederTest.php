<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\DataKepegawaian;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\PpdbPendaftar;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterAkademikAwalSeeder;
use Database\Seeders\TestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterAkademikAwalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_academic_seeder_creates_initial_active_rooms_idempotently_without_students(): void
    {
        $kelasCountBefore = Kelas::withTrashed()->count();
        $siswaCountBefore = Siswa::withTrashed()->count();
        $penempatanCountBefore = PenempatanSiswa::count();
        $ppdbCountBefore = PpdbPendaftar::count();
        $this->seed(MasterAkademikAwalSeeder::class);
        $this->seed(MasterAkademikAwalSeeder::class);

        $this->assertSame(1, TahunAjaran::where('tahun', '2026/2027')
            ->where('semester', 'Ganjil')
            ->where('status', 'aktif')
            ->count());
        $this->assertSame(6, Angkatan::count());
        $this->assertEqualsCanonicalizing(
            ['I', 'II', 'III', 'IV', 'V', 'VI'],
            KelasMaster::orderBy('tingkat')->pluck('tingkat')->all()
        );

        $this->assertSame(6, KelasGrup::count());
        $this->assertSame(24, Kelas::withTrashed()->count());

        foreach (['I', 'II', 'III', 'IV', 'V', 'VI'] as $index => $tingkat) {
            $angkatan = Angkatan::where('tahun', 2026 - $index)->firstOrFail();
            $kelasMaster = KelasMaster::where('tingkat', $tingkat)->firstOrFail();

            $this->assertDatabaseHas('kelas_grup', [
                'angkatan_id' => $angkatan->id,
                'kelas_master_id' => $kelasMaster->id,
            ]);
            $kelasGrup = KelasGrup::where('angkatan_id', $angkatan->id)
                ->where('kelas_master_id', $kelasMaster->id)
                ->firstOrFail();
            $this->assertEqualsCanonicalizing(
                [$tingkat . 'A', $tingkat . 'B', $tingkat . 'C', $tingkat . 'D'],
                Kelas::where('kelas_grup_id', $kelasGrup->id)->pluck('nama_kelas')->all()
            );
            $this->assertSame(
                1,
                KelasGrup::where('angkatan_id', $angkatan->id)->count(),
                'A seeded intake cohort should only contain its current grade.'
            );
        }

        $this->assertGreaterThan($kelasCountBefore, Kelas::withTrashed()->count());
        $this->assertSame($siswaCountBefore, Siswa::withTrashed()->count());
        $this->assertSame($penempatanCountBefore, PenempatanSiswa::count());
        $this->assertSame($ppdbCountBefore, PpdbPendaftar::count());
    }

    public function test_fresh_database_seed_creates_classes_for_the_assignment_screen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $principal = User::factory()->create([
            'role' => 'superadmin',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        $response = $this->actingAs($principal)
            ->get(route('superadmin.manajemen-penugasan.index'))
            ->assertOk();

        foreach (['I-A', 'II-A', 'III-A', 'IV-A', 'V-A', 'VI-A'] as $room) {
            $response->assertSee($room);
        }

        $this->assertSame(24, Kelas::withTrashed()->count());
        $this->assertSame(2, DataKepegawaian::count());
    }

    public function test_testing_seeder_creates_classes_for_qa_users(): void
    {
        $this->seed(TestingSeeder::class);

        $this->assertSame(24, Kelas::withTrashed()->count());
        $this->assertDatabaseHas('tahun_ajaran', [
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => 'IVA',
        ]);
    }
}