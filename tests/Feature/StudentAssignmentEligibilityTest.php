<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\KeputusanKenaikan;
use App\Models\PenempatanSiswa;
use App\Models\PindahanPendaftar;
use App\Models\PpdbPendaftar;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAssignmentEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->actingAs(User::factory()->create([
            'username' => 'assignment-' . random_int(100000, 999999),
            'role' => 'tu',
            'is_active' => true,
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]));
    }

    public function test_repeating_student_can_be_assigned_to_same_grade_in_another_cohort(): void
    {
        $fixture = $this->makeRepeatingStudent();

        $this->withViewErrors([])->get(route('operator.penempatan-siswa.create'))
            ->assertOk()
            ->assertSee($fixture['student']->nama)
            ->assertSee('Tinggal kelas I — TA 2026/2027')
            ->assertSee('Angkatan 2027');

        $this->post(route('operator.penempatan-siswa.store'), [
            'siswa_id' => $fixture['student']->id,
            'kelas_id' => $fixture['targetClass']->id,
        ])->assertRedirect(route('operator.kelas.rombel.show', $fixture['targetClass']->id));

        $this->assertDatabaseHas('penempatan_siswa', [
            'siswa_id' => $fixture['student']->id,
            'kelas_id' => $fixture['targetClass']->id,
            'tahun_ajaran_id' => $fixture['activeYear']->id,
            'tanggal_keluar' => null,
        ]);
        $this->assertNotNull($fixture['sourcePlacement']->fresh()->tanggal_keluar);
    }

    public function test_repeating_student_cannot_be_assigned_to_a_different_grade(): void
    {
        $fixture = $this->makeRepeatingStudent();

        $this->from(route('operator.penempatan-siswa.create'))
            ->post(route('operator.penempatan-siswa.store'), [
                'siswa_id' => $fixture['student']->id,
                'kelas_id' => $fixture['wrongGradeClass']->id,
            ])
            ->assertRedirect(route('operator.penempatan-siswa.create'))
            ->assertSessionHasErrors('kelas_id');

        $this->assertDatabaseMissing('penempatan_siswa', [
            'siswa_id' => $fixture['student']->id,
            'tahun_ajaran_id' => $fixture['activeYear']->id,
            'tanggal_keluar' => null,
        ]);
    }

    public function test_student_without_a_promotion_decision_can_be_assigned_manually(): void
    {
        $fixture = $this->makeRepeatingStudent();
        KeputusanKenaikan::where('siswa_id', $fixture['student']->id)
            ->where('tahun_ajaran_id', $fixture['sourceYear']->id)
            ->delete();

        $this->withViewErrors([])->get(route('operator.penempatan-siswa.create'))
            ->assertOk()
            ->assertSee($fixture['student']->nama)
            ->assertSee('Belum diputuskan — tingkat I — TA 2026/2027');

        $this->post(route('operator.penempatan-siswa.store'), [
            'siswa_id' => $fixture['student']->id,
            'kelas_id' => $fixture['targetClass']->id,
        ])->assertRedirect(route('operator.kelas.rombel.show', $fixture['targetClass']->id));
    }

    public function test_confirmed_ppdb_student_is_eligible_for_grade_one_only(): void
    {
        $activeYear = TahunAjaran::create([
            'tahun' => '2027/2028',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $cohort = Angkatan::create(['tahun' => 2027]);
        $gradeOne = $this->createClass($cohort, 'I', 'IA');
        $gradeTwo = $this->createClass($cohort, 'II', 'IIA');
        $student = Siswa::create([
            'nama' => 'Siswa Baru PPDB',
            'nis' => null,
            'jenis_kelamin' => 'P',
            'angkatan_id' => $cohort->id,
        ]);
        PpdbPendaftar::create([
            'no_pendaftaran' => 'PPDB-TEST-' . random_int(100000, 999999),
            'tanggal_pendaftaran' => '2027-01-10',
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'diterima',
            'status_daftar_ulang' => 'sudah',
            'nama' => $student->nama,
            'jenis_kelamin' => 'P',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Depok',
            'tanggal_lahir' => '2019-01-01',
            'agama' => 'Islam',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat test',
            'desa' => 'Desa Test',
            'kecamatan' => 'Kecamatan Test',
            'kabupaten' => 'Kota Depok',
            'provinsi' => 'Jawa Barat',
            'siswa_id' => $student->id,
        ]);

        $this->withViewErrors([])->get(route('operator.penempatan-siswa.create'))
            ->assertOk()
            ->assertSee($student->nama)
            ->assertSee('Siswa baru PPDB — tingkat I');

        $this->from(route('operator.penempatan-siswa.create'))
            ->post(route('operator.penempatan-siswa.store'), [
                'siswa_id' => $student->id,
                'kelas_id' => $gradeTwo->id,
            ])
            ->assertRedirect(route('operator.penempatan-siswa.create'))
            ->assertSessionHasErrors('kelas_id');

        $this->post(route('operator.penempatan-siswa.store'), [
            'siswa_id' => $student->id,
            'kelas_id' => $gradeOne->id,
        ])->assertRedirect(route('operator.kelas.rombel.show', $gradeOne->id));
    }

    public function test_transfer_student_is_limited_to_a_grade_room_active_in_the_current_year(): void
    {
        $activeYear = TahunAjaran::create([
            'tahun' => '2027/2028',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $currentCohort = Angkatan::create(['tahun' => 2024]);
        $historicalCohort = Angkatan::create(['tahun' => 2023]);
        $activeGradeFour = $this->createClass($currentCohort, 'IV', 'IVA');
        $emptyCurrentRoom = $this->createClass($currentCohort, 'IV', 'IVB');
        $historicalGradeFour = $this->createClass($historicalCohort, 'IV', 'IVA');
        $anchor = Siswa::create([
            'nama' => 'Siswa Aktif Kelas IV',
            'nis' => (string) random_int(1000000, 9999999),
            'jenis_kelamin' => 'L',
            'angkatan_id' => $currentCohort->id,
        ]);
        PenempatanSiswa::create([
            'siswa_id' => $anchor->id,
            'kelas_id' => $activeGradeFour->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal_masuk' => '2027-07-01',
            'tanggal_keluar' => null,
        ]);
        $transferStudent = Siswa::create([
            'nama' => 'Siswa Pindahan Tingkat IV',
            'nis' => (string) random_int(1000000, 9999999),
            'jenis_kelamin' => 'P',
            'angkatan_id' => $historicalCohort->id,
        ]);
        PindahanPendaftar::create([
            'no_pendaftaran' => 'PIND-TEST-' . random_int(100000, 999999),
            'tanggal_pendaftaran' => '2027-07-01',
            'status' => 'diterima',
            'tahun_ajaran_id' => $activeYear->id,
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'IV',
            'nama' => $transferStudent->nama,
            'jenis_kelamin' => 'P',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Depok',
            'tanggal_lahir' => '2016-01-01',
            'agama' => 'Islam',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat test',
            'desa' => 'Desa Test',
            'kecamatan' => 'Kecamatan Test',
            'kabupaten' => 'Kota Depok',
            'provinsi' => 'Jawa Barat',
            'status_daftar_ulang' => 'sudah',
            'siswa_id' => $transferStudent->id,
        ]);

        $this->withViewErrors([])->get(route('operator.penempatan-siswa.create'))
            ->assertOk()
            ->assertSee($transferStudent->nama)
            ->assertSee('Siswa pindahan — tingkat IV')
            ->assertSee('IV-A — Angkatan 2024')
            ->assertSee('IV-B — Angkatan 2024')
            ->assertDontSee('IV-A — Angkatan 2023');

        $this->from(route('operator.penempatan-siswa.create'))
            ->post(route('operator.penempatan-siswa.store'), [
                'siswa_id' => $transferStudent->id,
                'kelas_id' => $historicalGradeFour->id,
            ])
            ->assertRedirect(route('operator.penempatan-siswa.create'))
            ->assertSessionHasErrors('kelas_id');

        $this->post(route('operator.penempatan-siswa.store'), [
            'siswa_id' => $transferStudent->id,
            'kelas_id' => $emptyCurrentRoom->id,
        ])->assertRedirect(route('operator.kelas.rombel.show', $emptyCurrentRoom->id));
    }

    private function makeRepeatingStudent(): array
    {
        $sourceYear = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Genap',
            'status' => 'selesai',
        ]);
        $activeYear = TahunAjaran::create([
            'tahun' => '2027/2028',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $sourceCohort = Angkatan::create(['tahun' => 2026]);
        $targetCohort = Angkatan::create(['tahun' => 2027]);
        $sourceClass = $this->createClass($sourceCohort, 'I', 'IA');
        $targetClass = $this->createClass($targetCohort, 'I', 'IA');
        $wrongGradeClass = $this->createClass($targetCohort, 'II', 'IIA');
        $classmate = Siswa::create([
            'nama' => 'Siswa di Rombel Tahun Aktif',
            'nis' => (string) random_int(1000000, 9999999),
            'jenis_kelamin' => 'P',
            'angkatan_id' => $targetCohort->id,
        ]);
        PenempatanSiswa::create([
            'siswa_id' => $classmate->id,
            'kelas_id' => $targetClass->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal_masuk' => '2027-07-01',
            'tanggal_keluar' => null,
        ]);
        $student = Siswa::create([
            'nama' => 'Siswa Tinggal Kelas',
            'nis' => (string) random_int(1000000, 9999999),
            'jenis_kelamin' => 'L',
            'angkatan_id' => $sourceCohort->id,
        ]);
        $sourcePlacement = PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $sourceClass->id,
            'tahun_ajaran_id' => $sourceYear->id,
            'tanggal_masuk' => '2026-07-01',
            'tanggal_keluar' => '2027-06-30',
        ]);
        KeputusanKenaikan::create([
            'siswa_id' => $student->id,
            'kelas_id' => $sourceClass->id,
            'guru_id' => Guru::create([])->id,
            'tahun_ajaran_id' => $sourceYear->id,
            'status' => 'tinggal',
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);

        return compact(
            'activeYear',
            'sourceYear',
            'sourcePlacement',
            'student',
            'targetClass',
            'wrongGradeClass'
        );
    }

    private function createClass(Angkatan $angkatan, string $grade, string $name): Kelas
    {
        $master = KelasMaster::firstOrCreate(['tingkat' => $grade]);
        $group = KelasGrup::firstOrCreate([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $master->id,
        ]);

        return Kelas::create([
            'kelas_grup_id' => $group->id,
            'nama_kelas' => $name,
        ]);
    }
}
