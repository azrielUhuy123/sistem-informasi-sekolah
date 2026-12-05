<?php

namespace Tests\Feature;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\HariSekolah;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NationalHoliday;
use App\Models\PenempatanSiswa;
use App\Models\PengajuanJadwal;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\SemesterAttendanceRecapBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterAttendanceRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_semester_recap_filters_students_aggregates_months_and_links_to_monthly_recap(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.monthly_report', 'guru.semester_report']);
        $activeYear = TahunAjaran::current();
        $activeYear->semester = 'Ganjil';
        $activeYear->save();
        $yearStart = (int) explode('/', $activeYear->tahun, 2)[0];
        $yearEnd = $yearStart + 1;
        $guru = Guru::where('data_kepegawaian_id', $teacher->pegawai_id)->firstOrFail();
        $class = Kelas::create(['nama_kelas' => 'III-A']);
        $subject = MataPelajaran::create(['nama_mapel' => 'Matematika', 'jp_per_minggu' => 4]);
        $monday = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $firstMondayInJuly = Carbon::create($yearStart, 7, 1)->next(Carbon::MONDAY);
        $firstMondayInJanuary = Carbon::create($yearEnd, 1, 1)->next(Carbon::MONDAY);
        $holidayDate = $firstMondayInJuly->toDateString();
        $attendanceDate = $firstMondayInJuly->copy()->addWeek()->toDateString();
        $attendanceScheduleIds = [];

        foreach (['hadir', 'sakit', 'izin', 'alpha'] as $index => $status) {
            $period = JamPelajaran::create([
                'jam_ke' => $index + 1,
                'mulai' => sprintf('%02d:00', 8 + $index),
                'selesai' => sprintf('%02d:40', 8 + $index),
            ]);
            $schedule = PengajuanJadwal::create([
                'guru_id' => $guru->id,
                'kelas_id' => $class->id,
                'mapel_id' => $subject->id,
                'hari_id' => $monday->id,
                'jam_pelajaran_id' => $period->id,
                'tahun_ajaran_id' => $activeYear->id,
                'status' => 'approved',
            ]);
            $attendanceScheduleIds[$status] = $schedule->id;
        }

        $genapYear = TahunAjaran::create([
            'tahun' => $activeYear->tahun,
            'semester' => 'Genap',
            'status' => 'selesai',
        ]);
        $genapPeriod = JamPelajaran::create([
            'jam_ke' => 5,
            'mulai' => '13:00',
            'selesai' => '13:40',
        ]);
        $genapSchedule = PengajuanJadwal::create([
            'guru_id' => $guru->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'hari_id' => $monday->id,
            'jam_pelajaran_id' => $genapPeriod->id,
            'tahun_ajaran_id' => $genapYear->id,
            'status' => 'approved',
        ]);

        NationalHoliday::create([
            'holiday_date' => $holidayDate,
            'name' => 'Hari Libur Nasional',
        ]);
        $student = Siswa::create(['nama' => 'Rina Semester', 'nis' => 'NIS-SEMESTER']);
        PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal_masuk' => $yearStart . '-07-01',
        ]);
        foreach ($attendanceScheduleIds as $status => $scheduleId) {
            AbsensiSiswa::create([
                'siswa_id' => $student->id,
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $activeYear->id,
                'jadwal_id' => $scheduleId,
                'created_by' => $teacher->id,
                'tanggal' => $attendanceDate,
                'status' => $status,
            ]);
        }
        AbsensiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $genapYear->id,
            'jadwal_id' => $genapSchedule->id,
            'created_by' => $teacher->id,
            'tanggal' => $firstMondayInJanuary->toDateString(),
            'status' => 'hadir',
        ]);

        $this->actingAs($teacher);
        $this->get(route('guru-bidang.absensi.rekap-semester'))
            ->assertOk()
            ->assertViewIs('guru.absensi.rekap-semester')
            ->assertSee('id="dt-rekap-semester-filter-form"', false)
            ->assertSee('data-dt-global-search', false)
            ->assertSee('dt-filter-chips', false)
            ->assertSee('JUL (', false)
            ->assertSee('AGU (', false)
            ->assertSee('SEP (', false)
            ->assertSee('Export')
            ->assertSee('PDF')
            ->assertSee('Excel')
            ->assertSee('Persentase = hadir')
            ->assertSee('Semester Ganjil')
            ->assertSee('Semester Genap')
            ->assertViewHas('penempatan', fn ($placements) => $placements->total() === 1
                && $placements->perPage() === 50
                && $placements->count() === 1)
            ->assertViewHas('months', fn ($months) => count($months) === 6
                && $months[0]['period'] === sprintf('%04d-07', $yearStart)
                && $months[5]['period'] === sprintf('%04d-12', $yearStart)
                && $months[0]['holiday_count'] === 1
                && $months[0]['effective_days'] === $this->effectiveMondaysInJuly($yearStart, $holidayDate));

        $monthlyUrl = route('guru-bidang.absensi.rekap-bulanan', [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'period' => sprintf('%04d-07', $yearStart),
            'search' => 'Rina',
        ]);
        $this->get(route('guru-bidang.absensi.rekap-semester', [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'semester' => 'ganjil',
            'search' => 'Rina',
        ]))
            ->assertOk()
            ->assertSee('Rina Semester')
            ->assertSee('data-month-url="' . e($monthlyUrl) . '"', false)
            ->assertViewHas('rekap', fn ($rows) => count($rows) === 1
                && $rows[0]['months'][sprintf('%04d-07', $yearStart)]['hadir'] === 1
                && $rows[0]['months'][sprintf('%04d-07', $yearStart)]['sakit'] === 1
                && $rows[0]['months'][sprintf('%04d-07', $yearStart)]['izin'] === 1
                && $rows[0]['months'][sprintf('%04d-07', $yearStart)]['alpha'] === 1
                && $rows[0]['totals'] === [
                    'hadir' => 1,
                    'sakit' => 1,
                    'izin' => 1,
                    'alpha' => 1,
                ]
                && $rows[0]['scheduled_meetings'] > 0
                && $rows[0]['percentage'] === round(
                    100 / $rows[0]['scheduled_meetings'],
                    1
                ));

        $semesterData = app(SemesterAttendanceRecapBuilder::class)->build($guru->id, [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'semester' => 'ganjil',
            'search' => 'Rina',
        ], false);
        $expectedScheduledMeetings = array_sum(array_column($semesterData['months'], 'effective_days'))
            * count($attendanceScheduleIds);
        $this->assertSame($expectedScheduledMeetings, $semesterData['rekap'][0]['scheduled_meetings']);
        $this->assertSame(
            round((100 / $expectedScheduledMeetings), 1),
            $semesterData['rekap'][0]['percentage']
        );

        $this->get(route('guru-bidang.absensi.rekap-semester', [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'semester' => 'genap',
            'search' => 'Rina',
        ]))
            ->assertOk()
            ->assertViewHas('months', fn ($months) => count($months) === 6
                && $months[0]['period'] === sprintf('%04d-01', $yearEnd)
                && $months[5]['period'] === sprintf('%04d-06', $yearEnd))
            ->assertViewHas('rekap', fn ($rows) => count($rows) === 1
                && $rows[0]['months'][sprintf('%04d-01', $yearEnd)]['hadir'] === 1);

        $exportFilters = [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'semester' => 'ganjil',
            'search' => 'Rina',
        ];
        $this->get(route('guru-bidang.absensi.rekap-semester.export.pdf', $exportFilters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('guru-bidang.absensi.rekap-semester.export.excel', $exportFilters))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function effectiveMondaysInJuly(int $year, string $holidayDate): int
    {
        $effectiveDays = 0;
        $monthStart = Carbon::create($year, 7, 1);

        for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
            $date = Carbon::create($year, 7, $day);
            if ($date->dayOfWeekIso === Carbon::MONDAY && $date->toDateString() !== $holidayDate) {
                $effectiveDays++;
            }
        }

        return $effectiveDays;
    }
}
