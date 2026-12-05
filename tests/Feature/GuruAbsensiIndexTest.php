<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\HariSekolah;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengajuanJadwal;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruAbsensiIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_attendance_index_searches_full_roster_and_paginates_50_rows(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $teacher = $this->createAssignedTeacher('guru', ['guru.attendance']);
        $year = TahunAjaran::current();
        $schedule = $this->createSchedule($teacher->pegawai_id, $year->id, 'I-A');
        $class = $schedule->kelas;

        for ($number = 1; $number <= 55; $number++) {
            $student = Siswa::create([
                'nama' => sprintf('Roster Student %02d', $number),
                'nis' => sprintf('ROSTER-%04d', $number),
                'jenis_kelamin' => $number % 2 === 0 ? 'P' : 'L',
            ]);

            PenempatanSiswa::create([
                'siswa_id' => $student->id,
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $year->id,
                'tanggal_masuk' => now()->toDateString(),
            ]);
        }

        $baseUrl = route('guru-bidang.absensi.index');
        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get($baseUrl)
            ->assertOk()
            ->assertViewHas('penempatan', function ($penempatan): bool {
                return $penempatan->total() === 55
                    && $penempatan->count() === 50
                    && $penempatan->perPage() === 50;
            });

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get($baseUrl . '?search=ROSTER-0055')
            ->assertOk()
            ->assertSee('Roster Student 55')
            ->assertViewHas('penempatan', function ($penempatan): bool {
                return $penempatan->total() === 1 && $penempatan->count() === 1;
            });
    }

    public function test_attendance_index_rejects_a_schedule_owned_by_another_teacher(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00'));

        $teacher = $this->createAssignedTeacher('guru', ['guru.attendance']);
        $otherTeacher = $this->createAssignedTeacher('guru', ['guru.attendance']);
        $year = TahunAjaran::current();
        $ownSchedule = $this->createSchedule($teacher->pegawai_id, $year->id, 'I-B');
        $foreignSchedule = $this->createSchedule($otherTeacher->pegawai_id, $year->id, 'I-C');

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.absensi.index', [
                'jadwal_id' => $foreignSchedule->id,
            ]))
            ->assertNotFound();

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.absensi.index', [
                'jadwal_id' => $ownSchedule->id,
            ]))
            ->assertOk();
    }

    public function test_attendance_index_shows_an_empty_state_when_no_schedule_exists_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 08:00:00'));

        $teacher = $this->createAssignedTeacher('guru', ['guru.attendance']);

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.absensi.index'))
            ->assertOk()
            ->assertSee('Tidak Ada Jadwal Mengajar Hari Ini')
            ->assertDontSee('Mode pratinjau')
            ->assertViewHas('jadwals', fn ($jadwals): bool => $jadwals->isEmpty());
    }

    private function createSchedule(int $employeeId, int $yearId, string $className): PengajuanJadwal
    {
        $guru = Guru::query()
            ->where('data_kepegawaian_id', $employeeId)
            ->firstOrFail();
        $class = Kelas::create(['nama_kelas' => $className]);
        $subject = MataPelajaran::create([
            'nama_mapel' => 'Subject ' . $className,
            'jp_per_minggu' => 4,
        ]);
        $day = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $period = JamPelajaran::create([
            'jam_ke' => 1,
            'mulai' => '08:00',
            'selesai' => '08:40',
        ]);

        return PengajuanJadwal::create([
            'guru_id' => $guru->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'hari_id' => $day->id,
            'jam_pelajaran_id' => $period->id,
            'tahun_ajaran_id' => $yearId,
            'status' => 'approved',
        ]);
    }
}
