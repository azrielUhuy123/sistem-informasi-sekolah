<?php

namespace Database\Seeders;

use App\Models\AbsensiSiswa;
use App\Models\DataKepegawaian;
use App\Models\Guru;
use App\Models\HariSekolah;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengajuanJadwal;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceWeekendDemoSeeder extends Seeder
{
    private const QA_WALI_NIP = '9999000000000002';
    private const SCHEDULE_MARKER = '[DEMO-ABSENSI-WEEKEND-1D]';

    private const STUDENTS = [
        ['nama' => 'Siswa Demo Absensi 1-D 01', 'nis' => 'DEMO-ABS-1D-001', 'jenis_kelamin' => 'L', 'status' => 'hadir'],
        ['nama' => 'Siswa Demo Absensi 1-D 02', 'nis' => 'DEMO-ABS-1D-002', 'jenis_kelamin' => 'P', 'status' => 'izin'],
        ['nama' => 'Siswa Demo Absensi 1-D 03', 'nis' => 'DEMO-ABS-1D-003', 'jenis_kelamin' => 'L', 'status' => 'sakit'],
        ['nama' => 'Siswa Demo Absensi 1-D 04', 'nis' => 'DEMO-ABS-1D-004', 'jenis_kelamin' => 'P', 'status' => 'alpha'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'AttendanceWeekendDemoSeeder hanya boleh dijalankan pada environment local atau testing.'
            );
        }

        $tahunAjaran = TahunAjaran::current();
        if (! $tahunAjaran) {
            throw new RuntimeException('Tidak ada tahun ajaran aktif untuk data demo absensi.');
        }

        $kelas = $this->findTargetClass($tahunAjaran->id);
        $guru = $this->findTargetTeacher($kelas, $tahunAjaran->id);
        $mapel = MataPelajaran::query()->where('kode_mapel', 'BIND')->first();
        $jamPelajaran = JamPelajaran::query()->where('jam_ke', 1)->first();

        if (! $mapel || ! $jamPelajaran) {
            throw new RuntimeException(
                'Mata pelajaran Bahasa Indonesia atau jam pelajaran ke-1 belum tersedia. Jalankan seeder master akademik terlebih dahulu.'
            );
        }

        $createdBy = $guru->pegawai?->user?->id;
        if (! $createdBy) {
            throw new RuntimeException('Akun pengguna untuk guru demo absensi tidak ditemukan.');
        }

        DB::transaction(function () use ($kelas, $guru, $tahunAjaran, $mapel, $jamPelajaran, $createdBy): void {
            $students = $this->seedStudents($kelas, $tahunAjaran->id);
            $weekStart = now()->startOfWeek(Carbon::MONDAY);
            $weekendDates = [
                'Sabtu' => $weekStart->copy()->addDays(5)->toDateString(),
                'Minggu' => $weekStart->copy()->addDays(6)->toDateString(),
            ];

            foreach ([['nama' => 'Sabtu', 'urutan' => 6], ['nama' => 'Minggu', 'urutan' => 7]] as $dayData) {
                $hari = HariSekolah::query()->firstOrCreate(
                    ['nama' => $dayData['nama']],
                    ['urutan' => $dayData['urutan']]
                );

                $conflictingSchedule = PengajuanJadwal::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('hari_id', $hari->id)
                    ->where('jam_pelajaran_id', $jamPelajaran->id)
                    ->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where(function ($query): void {
                        $query->whereNull('catatan')
                            ->orWhere('catatan', '!=', self::SCHEDULE_MARKER);
                    })
                    ->exists();

                if ($conflictingSchedule) {
                    throw new RuntimeException(
                        "Kelas 1-D sudah memiliki jadwal non-demo pada hari {$dayData['nama']} jam ke-1; jadwal demo tidak dibuat agar tidak menimpa jadwal."
                    );
                }

                $jadwal = PengajuanJadwal::query()->updateOrCreate(
                    [
                        'guru_id' => $guru->id,
                        'kelas_id' => $kelas->id,
                        'mapel_id' => $mapel->id,
                        'hari_id' => $hari->id,
                        'jam_pelajaran_id' => $jamPelajaran->id,
                        'tahun_ajaran_id' => $tahunAjaran->id,
                        'catatan' => self::SCHEDULE_MARKER,
                    ],
                    ['status' => 'approved']
                );

                foreach ($students as $demoStudent) {
                    AbsensiSiswa::query()->updateOrCreate(
                        [
                            'jadwal_id' => $jadwal->id,
                            'siswa_id' => $demoStudent['student']->id,
                            'tanggal' => $weekendDates[$dayData['nama']],
                        ],
                        [
                            'kelas_id' => $kelas->id,
                            'tahun_ajaran_id' => $tahunAjaran->id,
                            'created_by' => $createdBy,
                            'status' => $demoStudent['status'],
                            'keterangan' => 'Data demo untuk pengujian absensi.',
                        ]
                    );
                }
            }
        });

        $this->command?->info(
            'Data demo absensi kelas 1-D berhasil disiapkan untuk Sabtu dan Minggu dengan status hadir, izin, sakit, dan alpha. Gunakan akun QA Guru Wali Kelas untuk membuka halaman absensi.'
        );
    }

    private function findTargetClass(int $tahunAjaranId): Kelas
    {
        $candidates = Kelas::query()
            ->with('kelasGrup.kelasMaster')
            ->get()
            ->filter(fn (Kelas $kelas): bool => in_array(
                mb_strtoupper(trim((string) $kelas->nama_kelas_label)),
                ['1-D', 'I-D'],
                true
            ))
            ->values();

        $classesWithActiveStudents = $candidates
            ->filter(fn (Kelas $kelas): bool => $kelas->siswaAktif($tahunAjaranId)->exists())
            ->values();

        if ($classesWithActiveStudents->count() === 1) {
            return $classesWithActiveStudents->first();
        }

        if ($classesWithActiveStudents->isEmpty() && $candidates->count() === 1) {
            return $candidates->first();
        }

        throw new RuntimeException(
            'Kelas 1-D tidak ditemukan secara unik. Pastikan hanya ada satu kelas 1-D yang memiliki penempatan siswa pada tahun ajaran aktif.'
        );
    }

    private function findTargetTeacher(Kelas $kelas, int $tahunAjaranId): Guru
    {
        $qaEmployee = DataKepegawaian::query()
            ->where('nip', self::QA_WALI_NIP)
            ->first();

        $qaGuru = $qaEmployee?->guru;
        if ($qaGuru) {
            return $qaGuru;
        }

        $waliGuru = WaliKelas::query()
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->first()
            ?->guru;

        if ($waliGuru) {
            return $waliGuru;
        }

        throw new RuntimeException(
            'Guru QA Wali Kelas dan wali kelas aktif untuk kelas 1-D tidak ditemukan.'
        );
    }

    private function seedStudents(Kelas $kelas, int $tahunAjaranId): array
    {
        $students = [];

        foreach (self::STUDENTS as $studentData) {
            $student = Siswa::withTrashed()
                ->where('nis', $studentData['nis'])
                ->first();

            if ($student?->trashed() || ($student && $student->nama !== $studentData['nama'])) {
                throw new RuntimeException(
                    "NIS demo {$studentData['nis']} sudah digunakan oleh data siswa lain."
                );
            }

            if (! $student) {
                $student = Siswa::query()->create([
                    'nama' => $studentData['nama'],
                    'nis' => $studentData['nis'],
                    'jenis_kelamin' => $studentData['jenis_kelamin'],
                    'angkatan_id' => $kelas->kelasGrup?->angkatan_id,
                ]);
            }

            $placement = PenempatanSiswa::query()
                ->where('siswa_id', $student->id)
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->whereNull('tanggal_keluar')
                ->first();

            if ($placement && (int) $placement->kelas_id !== (int) $kelas->id) {
                throw new RuntimeException(
                    "Siswa demo {$student->nama} sudah ditempatkan pada kelas lain di tahun ajaran aktif."
                );
            }

            if (! $placement) {
                PenempatanSiswa::query()->create([
                    'siswa_id' => $student->id,
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'tanggal_masuk' => now()->toDateString(),
                ]);
            }

            $students[] = [
                'student' => $student,
                'status' => $studentData['status'],
            ];
        }

        return $students;
    }
}
