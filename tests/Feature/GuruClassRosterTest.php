<?php

namespace Tests\Feature;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\HariSekolah;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NationalHoliday;
use App\Models\NilaiSiswa;
use App\Models\PenempatanSiswa;
use App\Models\PerkembanganSiswa;
use App\Models\PengajuanJadwal;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use App\Services\MonthlyAttendanceRecapBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruClassRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_roster_shows_filtered_student_metrics_and_persists_overall_rating(): void
    {
        $teacher = $this->createAssignedTeacher('wali', ['wali.classes', 'wali.development']);
        $year = TahunAjaran::current();
        $calendarYear = (int) explode('/', $year->tahun, 2)[0];
        $class = Kelas::create(['nama_kelas' => 'IV-A']);
        WaliKelas::create([
            'guru_id' => $teacher->guru->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
        ]);
        $student = Siswa::create([
            'nama' => 'Alya Siswa',
            'nis' => 'NIS-ALYA',
            'nisn' => '0099887766',
            'jenis_kelamin' => 'P',
            'nama_wali' => 'Budi Wali',
            'telepon_wali' => '08123456789',
        ]);
        PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => $calendarYear . '-07-01',
        ]);
        $otherStudent = Siswa::create([
            'nama' => 'Zaki Siswa',
            'nis' => 'NIS-ZAKI',
        ]);
        PenempatanSiswa::create([
            'siswa_id' => $otherStudent->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => $calendarYear . '-07-01',
        ]);
        foreach (['hadir', 'izin'] as $status) {
            AbsensiSiswa::create([
                'siswa_id' => $student->id,
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $year->id,
                'created_by' => $teacher->id,
                'tanggal' => now()->toDateString(),
                'status' => $status,
            ]);
        }
        $subject = MataPelajaran::create(['nama_mapel' => 'Matematika', 'jp_per_minggu' => 4]);
        NilaiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->guru->id,
            'mapel_id' => $subject->id,
            'tahun_ajaran_id' => $year->id,
            'nilai_akhir' => 80,
        ]);
        PerkembanganSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->guru->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
            'label_perkembangan' => 'baik',
            'karakter' => 'Bertanggung jawab',
        ]);

        $this->actingAs($teacher)
            ->get(route('walikelas.kelas-saya', [
                'search' => 'Alya',
                'gender' => ['P'],
                'rating' => ['baik'],
            ]))
            ->assertOk()
            ->assertViewIs('guru.kelas-saya.index')
            ->assertViewHas('penempatan', function ($penempatan) {
                $row = $penempatan->first();

                return $penempatan->total() === 1
                    && $row->persentase_kehadiran === 50
                    && (float) $row->rata_rata_nilai === 80.0;
            })
            ->assertSee('Kontak Wali Murid')
            ->assertSee('Status Perkembangan')
            ->assertSee('Budi Wali');

        $this->get(route('walikelas.perkembangan.index', ['search' => 'Alya']))
            ->assertOk()
            ->assertSee('data-dt-global-search', false)
            ->assertSee('Pencarian: Alya')
            ->assertDontSee('local-toolbar')
            ->assertViewHas('penempatan', fn ($penempatan) => $penempatan->total() === 1);

        $this->post(route('walikelas.perkembangan.store'), [
            'perkembangan' => [
                $student->id => [
                    'label_perkembangan' => 'cukup',
                    'karakter' => 'Mulai lebih mandiri',
                    'sosial' => '',
                    'disiplin' => '',
                    'kebersihan' => '',
                    'catatan' => '',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('perkembangan_siswa', [
            'siswa_id' => $student->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
            'label_perkembangan' => 'cukup',
            'karakter' => 'Mulai lebih mandiri',
        ]);
    }

    public function test_guru_bidang_roster_is_scoped_to_approved_subjects_and_development_is_read_only(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.classes', 'guru.development', 'guru.grades']);
        $year = TahunAjaran::current();
        $guru = Guru::where('data_kepegawaian_id', $teacher->pegawai_id)->firstOrFail();
        $class = Kelas::create(['nama_kelas' => 'V-A']);
        $student = Siswa::create(['nama' => 'Raka Siswa', 'nis' => 'NIS-RAKA']);
        PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);
        $otherStudent = Siswa::create(['nama' => 'Sari Pelajar', 'nis' => 'NIS-SARI']);
        PenempatanSiswa::create([
            'siswa_id' => $otherStudent->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);
        $subject = MataPelajaran::create(['nama_mapel' => 'IPA', 'jp_per_minggu' => 4]);
        $day = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $period = JamPelajaran::create([
            'jam_ke' => 1,
            'mulai' => '08:00',
            'selesai' => '08:40',
        ]);
        PengajuanJadwal::create([
            'guru_id' => $guru->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'hari_id' => $day->id,
            'jam_pelajaran_id' => $period->id,
            'tahun_ajaran_id' => $year->id,
            'status' => 'approved',
        ]);
        NilaiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'guru_id' => $guru->id,
            'mapel_id' => $subject->id,
            'tahun_ajaran_id' => $year->id,
            'nilai_akhir' => 80,
        ]);
        $unassignedSubject = MataPelajaran::create(['nama_mapel' => 'Seni', 'jp_per_minggu' => 2]);
        NilaiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'guru_id' => $guru->id,
            'mapel_id' => $unassignedSubject->id,
            'tahun_ajaran_id' => $year->id,
            'nilai_akhir' => 100,
        ]);
        PerkembanganSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
            'label_perkembangan' => 'cukup',
            'karakter' => 'Berpartisipasi aktif',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru-bidang.kelas-saya.index'))
            ->assertOk()
            ->assertViewHas('penempatan', function ($penempatan) use ($student) {
                return $penempatan->total() === 2
                    && (float) $penempatan->firstWhere('siswa_id', $student->id)->rata_rata_nilai === 80.0;
            })
            ->assertSee('Raka Siswa')
            ->assertSee('Lihat perkembangan');

        $this->get(route('guru-bidang.nilai.index', [
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'search' => 'Raka',
        ]))
            ->assertOk()
            ->assertSee('data-dt-global-search', false)
            ->assertDontSee('local-toolbar')
            ->assertSee('Pencarian: Raka')
            ->assertSee('Kelas: V-A')
            ->assertSee('Mata Pelajaran: IPA')
            ->assertSee('Raka Siswa')
            ->assertDontSee('Sari Pelajar')
            ->assertViewHas('penempatan', fn ($penempatan) => $penempatan->count() === 1);

        $this->get(route('guru-bidang.perkembangan.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertSee('Cukup')
            ->assertSee('Kelas: V-A')
            ->assertDontSee('Berpartisipasi aktif')
            ->assertDontSee('name="perkembangan[' . $student->id . '][label_perkembangan]"', false);

        $this->post(route('guru-bidang.perkembangan.store'), [
            'perkembangan' => [
                $student->id => ['label_perkembangan' => 'baik'],
            ],
        ])->assertForbidden();

        $this->assertDatabaseHas('perkembangan_siswa', [
            'siswa_id' => $student->id,
            'label_perkembangan' => 'cukup',
        ]);
    }

    public function test_monthly_absence_recap_uses_x_table_and_class_scoped_filters(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.monthly_report']);
        $year = TahunAjaran::current();
        $calendarYear = (int) explode('/', $year->tahun, 2)[0];
        $periodKey = sprintf('%04d-09', $calendarYear);
        $guru = Guru::where('data_kepegawaian_id', $teacher->pegawai_id)->firstOrFail();
        $class = Kelas::create(['nama_kelas' => 'II-A']);
        $otherClass = Kelas::create(['nama_kelas' => 'II-B']);
        $subjects = [
            MataPelajaran::create(['nama_mapel' => 'IPA', 'jp_per_minggu' => 4]),
            MataPelajaran::create(['nama_mapel' => 'Matematika', 'jp_per_minggu' => 4]),
            MataPelajaran::create(['nama_mapel' => 'Seni', 'jp_per_minggu' => 2]),
        ];
        $day = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $periods = [
            JamPelajaran::create(['jam_ke' => 1, 'mulai' => '08:00', 'selesai' => '08:40']),
            JamPelajaran::create(['jam_ke' => 2, 'mulai' => '08:40', 'selesai' => '09:20']),
            JamPelajaran::create(['jam_ke' => 3, 'mulai' => '09:20', 'selesai' => '10:00']),
        ];

        foreach ([
            [$class, $subjects[0], $periods[0]],
            [$class, $subjects[1], $periods[1]],
            [$class, $subjects[1], $periods[2]],
            [$otherClass, $subjects[2], $periods[2]],
        ] as [$assignedClass, $subject, $period]) {
            PengajuanJadwal::create([
                'guru_id' => $guru->id,
                'kelas_id' => $assignedClass->id,
                'mapel_id' => $subject->id,
                'hari_id' => $day->id,
                'jam_pelajaran_id' => $period->id,
                'tahun_ajaran_id' => $year->id,
                'status' => 'approved',
            ]);
        }

        $student = Siswa::create(['nama' => 'Rina Rekap Bulanan', 'nis' => 'NIS-REKAP']);
        PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => $calendarYear . '-07-01',
        ]);
        $otherStudent = Siswa::create(['nama' => 'Zaki Siswa Lain', 'nis' => 'NIS-ZAKI']);
        PenempatanSiswa::create([
            'siswa_id' => $otherStudent->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'tanggal_masuk' => $calendarYear . '-07-01',
        ]);

        $historicalPeriod = TahunAjaran::create([
            'tahun' => $year->tahun,
            'semester' => $year->semester === 'Ganjil' ? 'Genap' : 'Ganjil',
            'status' => 'selesai',
        ]);
        $historicalSchedule = PengajuanJadwal::create([
            'guru_id' => $guru->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'hari_id' => $day->id,
            'jam_pelajaran_id' => $periods[0]->id,
            'tahun_ajaran_id' => $historicalPeriod->id,
            'status' => 'approved',
        ]);
        $holidayDate = $calendarYear . '-09-14';
        NationalHoliday::create([
            'holiday_date' => $holidayDate,
            'name' => 'Hari Libur Nasional',
        ]);
        AbsensiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'jadwal_id' => $classSchedule = PengajuanJadwal::where('kelas_id', $class->id)
                ->where('mapel_id', $subjects[1]->id)
                ->where('jam_pelajaran_id', $periods[1]->id)
                ->where('tahun_ajaran_id', $year->id)
                ->value('id'),
            'created_by' => $teacher->id,
            'tanggal' => $calendarYear . '-09-07',
            'status' => 'hadir',
        ]);
        AbsensiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'jadwal_id' => $classSchedule,
            'created_by' => $teacher->id,
            'tanggal' => $holidayDate,
            'status' => 'hadir',
        ]);
        AbsensiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'jadwal_id' => $classSchedule,
            'created_by' => $teacher->id,
            'tanggal' => $calendarYear . '-09-21',
            'status' => 'alpha',
        ]);
        AbsensiSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $historicalPeriod->id,
            'jadwal_id' => $historicalSchedule->id,
            'created_by' => $teacher->id,
            'tanggal' => $calendarYear . '-09-07',
            'status' => 'izin',
        ]);

        $this->actingAs($teacher);
        $this->assertContains(
            $periodKey,
            app(MonthlyAttendanceRecapBuilder::class)->periodOptions(),
            'The selected test period must belong to the active academic year.'
        );
        $this->get(route('guru-bidang.absensi.rekap-bulanan', [
                'kelas_id' => $class->id,
                'mapel_id' => $subjects[1]->id,
                'period' => $periodKey,
                'search' => 'Rina',
            ]))
            ->assertOk()
            ->assertViewIs('guru.absensi.rekap-bulanan')
            ->assertSee('id="dt-rekap-bulanan-filter-form"', false)
            ->assertSee('data-dt-global-search', false)
            ->assertSee('name="kelas_id"', false)
            ->assertSee('name="mapel_id"', false)
            ->assertSee('name="period"', false)
            ->assertSee('Rekapitulasi Bulanan')
            ->assertSee('dt-filter-chips', false)
            ->assertSee('Pilih jadwal', false)
            ->assertSee('Export')
            ->assertSee('Matematika')
            ->assertSee('Rina Rekap Bulanan')
            ->assertDontSee('Zaki Siswa Lain')
            ->assertSee('Libur')
            ->assertSee('NIS:')
            ->assertSee('pdf')
            ->assertSee('excel')
            ->assertDontSee('local-toolbar')
            ->assertViewHas('kelasList', fn ($kelasList) => $kelasList->count() === 2)
            ->assertViewHas('mapels', fn ($mapels) => $mapels->count() === 2
                && !$mapels->contains('nama_mapel', 'Seni'))
            ->assertViewHas('periodOptions', fn ($options) => count($options) === 24)
            ->assertViewHas('rekap', fn ($rekap) => count($rekap) === 1
                && $rekap[0]['hadir'] === 1
                && $rekap[0]['izin'] === 0
                && $rekap[0]['alpha'] === 1
                && $rekap[0]['scheduled_meetings'] === 6
                && $rekap[0]['percentage'] === 16.7
                && $rekap[0]['days'][14]['holiday'] === 'Hari Libur Nasional');

        $this->get(route('guru-bidang.absensi.rekap-bulanan', [
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'period' => ($calendarYear + 2) . '-09',
        ]))->assertSessionHasErrors('period');

        $this->patch(route('guru-bidang.absensi.rekap-bulanan.update'), [
            'jadwal_id' => $classSchedule,
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'tanggal' => $calendarYear . '-09-28',
            'period' => $periodKey,
            'status' => 'sakit',
            'keterangan' => 'Surat dokter',
        ])->assertRedirect();

        $this->assertDatabaseHas('absensi_siswa', [
            'jadwal_id' => $classSchedule,
            'siswa_id' => $student->id,
            'tanggal' => $calendarYear . '-09-28',
            'status' => 'sakit',
            'keterangan' => 'Surat dokter',
        ]);

        $this->patch(route('guru-bidang.absensi.rekap-bulanan.update'), [
            'jadwal_id' => $classSchedule,
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'tanggal' => $holidayDate,
            'period' => $periodKey,
            'status' => 'hadir',
        ])->assertStatus(422);

        $wrongSubjectSchedule = PengajuanJadwal::where('kelas_id', $class->id)
            ->where('mapel_id', $subjects[0]->id)
            ->where('tahun_ajaran_id', $year->id)
            ->value('id');
        $this->patch(route('guru-bidang.absensi.rekap-bulanan.update'), [
            'jadwal_id' => $wrongSubjectSchedule,
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'tanggal' => $calendarYear . '-09-28',
            'period' => $periodKey,
            'status' => 'hadir',
        ])->assertNotFound();

        $this->get(route('guru-bidang.absensi.rekap-bulanan.export.pdf', [
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'period' => $periodKey,
            'search' => 'Rina',
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->get(route('guru-bidang.absensi.rekap-bulanan.export.excel', [
            'kelas_id' => $class->id,
            'mapel_id' => $subjects[1]->id,
            'period' => $periodKey,
            'search' => 'Rina',
        ]))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_wali_can_open_monthly_recap_through_the_shared_table_route(): void
    {
        $wali = $this->createAssignedTeacher('wali', ['wali.monthly_report']);
        $year = TahunAjaran::current();
        $yearStart = (int) explode('/', $year->tahun, 2)[0];
        $guru = Guru::where('data_kepegawaian_id', $wali->pegawai_id)->firstOrFail();
        $class = Kelas::create(['nama_kelas' => 'IV-A']);
        $subject = MataPelajaran::create(['nama_mapel' => 'Bahasa Indonesia', 'jp_per_minggu' => 4]);
        $day = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $period = JamPelajaran::create(['jam_ke' => 1, 'mulai' => '08:00', 'selesai' => '08:40']);
        PengajuanJadwal::create([
        'guru_id' => $guru->id,
        'kelas_id' => $class->id,
        'mapel_id' => $subject->id,
        'hari_id' => $day->id,
        'jam_pelajaran_id' => $period->id,
        'tahun_ajaran_id' => $year->id,
        'status' => 'approved',
        ]);
        $student = Siswa::create(['nama' => 'Dina Wali', 'nis' => 'NIS-DINA']);
        PenempatanSiswa::create([
        'siswa_id' => $student->id,
        'kelas_id' => $class->id,
        'tahun_ajaran_id' => $year->id,
        'tanggal_masuk' => $yearStart . '-07-01',
        ]);

        $this->actingAs($wali)
        ->withSession(['active_penugasan' => 'wali'])
        ->get(route('walikelas.absensi.rekap-bulanan', [
            'period' => sprintf('%04d-09', $yearStart),
        ]))
        ->assertOk()
        ->assertViewIs('guru.absensi.rekap-bulanan')
        ->assertSee('Dina Wali')
        ->assertSee('/walikelas/rekap-semester');
    }
}
