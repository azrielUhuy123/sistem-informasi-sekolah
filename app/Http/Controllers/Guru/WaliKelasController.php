<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSiswa;
use App\Models\NilaiSiswa;
use App\Models\PengajuanJadwal;
use App\Models\PerkembanganSiswa;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\WaliKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WaliKelasController extends Controller
{
    public function kelasSaya(Request $request)
    {
        $guru = Auth::user()?->guru;

        if (!$guru) {

            abort(403);
        }

        /*
        |--------------------------------------------------------------------------
        | CEK WALIKELAS
        |--------------------------------------------------------------------------
        */

        $waliKelas = WaliKelas::with('kelas')
            ->where(
                'guru_id',
                $guru->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->first();

        /*
        |--------------------------------------------------------------------------
        | JIKA WALIKELAS
        |--------------------------------------------------------------------------
        */

        if ($waliKelas) {
            $kelas = $waliKelas->kelas;
            $directory = $this->studentDirectory($request, [$kelas->id], current_tahun_id());

            return view('guru.kelas-saya.index', array_merge($directory, [
                'waliKelas' => $waliKelas,
                'kelas' => $kelas,
                'viewMode' => 'wali',
                'teacherMapelsByClass' => collect(),
            ]));
        }

        /*
        |--------------------------------------------------------------------------
        | GURU BIDANG
        |--------------------------------------------------------------------------
        */

        $kelasDiampu = PengajuanJadwal::with([
                'kelas',
                'mapel',
            ])
            ->where(
                'guru_id',
                $guru->id
            )
            ->whereIn(
                'status',
                ['approved', 'published']
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->get()
            ->unique(function ($item) {

                return $item->kelas_id . '-' . $item->mapel_id;
            })
            ->values();

        foreach ($kelasDiampu as $item) {

            /*
            |--------------------------------------------------------------------------
            | TOTAL SISWA
            |--------------------------------------------------------------------------
            */

            $item->total_siswa = $item->kelas
                ->siswaAktif()
                ->count();

            /*
            |--------------------------------------------------------------------------
            | NILAI TERISI
            |--------------------------------------------------------------------------
            */

            $item->nilai_terisi = NilaiSiswa::where(
                    'kelas_id',
                    $item->kelas_id
                )
                ->where(
                    'mapel_id',
                    $item->mapel_id
                )
                ->where(
                    'tahun_ajaran_id',
                    current_tahun_id()
                )
                ->count();
        }
        return view('guru.kelas-saya.guru-bidang',
            compact(
                'kelasDiampu'
            )
        );
    }

    public function kelasDiampu(Request $request)
    {
        $guru = Auth::user()?->guru;
        abort_unless($guru, 403);

        $tahunAjaranId = current_tahun_id();
        $kelasMapel = PengajuanJadwal::with(['kelas', 'mapel'])
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('status', ['approved', 'published'])
            ->get()
            ->unique(fn ($jadwal) => $jadwal->kelas_id . '-' . $jadwal->mapel_id)
            ->values();

        $mapelsByClass = $kelasMapel->groupBy('kelas_id');
        $classIds = $mapelsByClass->keys()->all();
        $mapelIdsByClass = $mapelsByClass
            ->map(fn ($items) => $items->pluck('mapel_id')->unique()->values()->all())
            ->all();
        $directory = $this->studentDirectory(
            $request,
            $classIds,
            $tahunAjaranId,
            $mapelIdsByClass
        );

        foreach ($directory['penempatan'] as $item) {
            $item->teacher_mapels = $mapelsByClass->get($item->kelas_id, collect());
        }

        return view('guru.kelas-saya.index', array_merge($directory, [
            'kelas' => null,
            'waliKelas' => null,
            'viewMode' => 'guru',
            'teacherMapelsByClass' => $mapelsByClass,
        ]));
    }

    private function studentDirectory(
        Request $request,
        array $classIds,
        ?int $tahunAjaranId,
        ?array $mapelIdsByClass = null
    ): array {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'array'],
            'gender.*' => ['string', 'in:L,P'],
            'rating' => ['nullable', 'array'],
            'rating.*' => ['string', 'in:' . implode(',', array_keys(PerkembanganSiswa::LABEL_PERKEMBANGAN))],
            'completion' => ['nullable', 'array'],
            'completion.*' => ['string', 'in:belum_ada,belum_lengkap,lengkap'],
        ]);

        $search = trim($validated['search'] ?? '');
        $selectedGenders = array_values(array_unique($validated['gender'] ?? []));
        $selectedRatings = array_values(array_unique($validated['rating'] ?? []));
        $selectedCompletion = array_values(array_unique($validated['completion'] ?? []));

        $query = PenempatanSiswa::query()
            ->with([
                'siswa.perkembangan' => fn ($query) => $query->where('tahun_ajaran_id', $tahunAjaranId),
                'kelas',
            ])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereNull('tanggal_keluar')
            ->whereIn('kelas_id', $classIds)
            ->whereHas('siswa')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('siswa', function ($query) use ($search) {
                    $query->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%')
                        ->orWhere('nisn', 'like', '%' . $search . '%')
                        ->orWhere('nama_wali', 'like', '%' . $search . '%')
                        ->orWhere('telepon_wali', 'like', '%' . $search . '%');
                });
            })
            ->when($selectedGenders !== [], function ($query) use ($selectedGenders) {
                $query->whereHas('siswa', fn ($query) => $query->whereIn('jenis_kelamin', $selectedGenders));
            })
            ->when($selectedRatings !== [], function ($query) use ($selectedRatings, $tahunAjaranId) {
                $query->whereHas('siswa.perkembangan', function ($query) use ($selectedRatings, $tahunAjaranId) {
                    $query->where('tahun_ajaran_id', $tahunAjaranId)
                        ->whereIn('label_perkembangan', $selectedRatings);
                });
            })
            ->when($selectedCompletion !== [], function ($query) use ($selectedCompletion, $tahunAjaranId) {
                $query->where(function ($query) use ($selectedCompletion, $tahunAjaranId) {
                    foreach ($selectedCompletion as $completion) {
                        $query->orWhere(function ($query) use ($completion, $tahunAjaranId) {
                            if ($completion === 'belum_ada') {
                                $query->whereDoesntHave('siswa.perkembangan', fn ($query) => $query->where('tahun_ajaran_id', $tahunAjaranId));
                                return;
                            }

                            $query->whereHas('siswa.perkembangan', function ($query) use ($completion, $tahunAjaranId) {
                                $query->where('tahun_ajaran_id', $tahunAjaranId);
                                $filledCount = "(CASE WHEN NULLIF(TRIM(karakter), '') IS NOT NULL THEN 1 ELSE 0 END"
                                    . " + CASE WHEN NULLIF(TRIM(sosial), '') IS NOT NULL THEN 1 ELSE 0 END"
                                    . " + CASE WHEN NULLIF(TRIM(disiplin), '') IS NOT NULL THEN 1 ELSE 0 END"
                                    . " + CASE WHEN NULLIF(TRIM(kebersihan), '') IS NOT NULL THEN 1 ELSE 0 END"
                                    . " + CASE WHEN NULLIF(TRIM(catatan), '') IS NOT NULL THEN 1 ELSE 0 END)";

                                $query->whereRaw($completion === 'lengkap'
                                    ? $filledCount . ' = 5'
                                    : $filledCount . ' BETWEEN 1 AND 4');
                            });
                        });
                    }
                });
            })
            ->orderBy('kelas_id')
            ->orderBy('id');

        if (!$tahunAjaranId || $classIds === []) {
            $query->whereRaw('1 = 0');
        }

        $penempatan = $query->paginate(50)->withQueryString();
        $studentIds = $penempatan->getCollection()
            ->pluck('siswa_id')
            ->filter()
            ->values();

        $attendance = AbsensiSiswa::query()
            ->selectRaw('siswa_id, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as hadir', ['hadir'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('siswa_id', $studentIds)
            ->groupBy('siswa_id')
            ->get()
            ->keyBy('siswa_id');

        $grades = NilaiSiswa::query()
            ->select(['siswa_id', 'kelas_id', 'mapel_id', 'nilai_akhir'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('kelas_id', $classIds)
            ->whereIn('siswa_id', $studentIds)
            ->when($mapelIdsByClass !== null, function ($query) use ($mapelIdsByClass) {
                $query->where(function ($query) use ($mapelIdsByClass) {
                    foreach ($mapelIdsByClass as $classId => $mapelIds) {
                        $query->orWhere(function ($query) use ($classId, $mapelIds) {
                            $query->where('kelas_id', $classId)
                                ->whereIn('mapel_id', $mapelIds);
                        });
                    }
                });
            })
            ->get()
            ->groupBy('siswa_id');

        foreach ($penempatan as $item) {
            $attendanceRow = $attendance->get($item->siswa_id);
            $item->persentase_kehadiran = $attendanceRow && (int) $attendanceRow->total > 0
                ? (int) round(((int) $attendanceRow->hadir / (int) $attendanceRow->total) * 100)
                : null;

            $studentGrades = $grades->get($item->siswa_id, collect())
                ->where('kelas_id', $item->kelas_id);
            if ($mapelIdsByClass !== null) {
                $studentGrades = $studentGrades->whereIn(
                    'mapel_id',
                    $mapelIdsByClass[$item->kelas_id] ?? []
                );
            }
            $item->rata_rata_nilai = $studentGrades->avg('nilai_akhir');

            $item->perkembangan = $item->siswa?->perkembangan->sortByDesc('updated_at')->first();
            $filled = collect(['karakter', 'sosial', 'disiplin', 'kebersihan', 'catatan'])
                ->filter(fn ($field) => filled($item->perkembangan?->{$field}))
                ->count();
            $item->status_perkembangan = $filled === 0
                ? 'belum_ada'
                : ($filled < 5 ? 'belum_lengkap' : 'lengkap');
        }

        $ratingOptions = collect(PerkembanganSiswa::LABEL_PERKEMBANGAN)
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
        $completionOptions = [
            ['value' => 'belum_ada', 'label' => 'Belum Ada Catatan'],
            ['value' => 'belum_lengkap', 'label' => 'Catatan Belum Lengkap'],
            ['value' => 'lengkap', 'label' => 'Catatan Lengkap'],
        ];
        $filterGroups = [
            [
                'name' => 'gender',
                'title' => 'Jenis Kelamin',
                'options' => [
                    ['value' => 'L', 'label' => 'Laki-laki'],
                    ['value' => 'P', 'label' => 'Perempuan'],
                ],
                'selected' => $selectedGenders,
            ],
            [
                'name' => 'rating',
                'title' => 'Rating Perkembangan',
                'options' => $ratingOptions,
                'selected' => $selectedRatings,
            ],
            [
                'name' => 'completion',
                'title' => 'Kelengkapan Catatan',
                'options' => $completionOptions,
                'selected' => $selectedCompletion,
            ],
        ];
        $filterCriteria = [
            ['name' => 'search', 'label' => 'Pencarian', 'value' => $search],
        ];
        foreach ($selectedGenders as $gender) {
            $filterCriteria[] = [
                'name' => 'gender',
                'label' => 'Jenis Kelamin',
                'value' => $gender,
                'display' => $gender === 'L' ? 'Laki-laki' : 'Perempuan',
            ];
        }
        foreach ($selectedRatings as $rating) {
            $filterCriteria[] = [
                'name' => 'rating',
                'label' => 'Rating',
                'value' => $rating,
                'display' => PerkembanganSiswa::LABEL_PERKEMBANGAN[$rating],
            ];
        }
        foreach ($selectedCompletion as $completion) {
            $filterCriteria[] = [
                'name' => 'completion',
                'label' => 'Kelengkapan',
                'value' => $completion,
                'display' => collect($completionOptions)->firstWhere('value', $completion)['label'],
            ];
        }

        return [
            'penempatan' => $penempatan,
            'search' => $search,
            'filterGroups' => $filterGroups,
            'filterCriteria' => $filterCriteria,
            'hasActiveFilter' => $search !== '' || $selectedGenders !== [] || $selectedRatings !== [] || $selectedCompletion !== [],
            'columns' => [
                'attendance_number' => ['label' => 'Absen', 'width' => '5rem'],
                'student' => ['label' => 'Nama', 'locked' => true],
                'nis' => ['label' => 'NIS', 'width' => '8rem'],
                'nisn' => ['label' => 'NISN', 'width' => '8rem'],
                'gender' => ['label' => 'Jenis Kelamin', 'width' => '8rem'],
                'guardian' => ['label' => 'Kontak Wali Murid', 'width' => '12rem'],
                'attendance' => ['label' => 'Kehadiran', 'width' => '8rem'],
                'grade_average' => ['label' => 'Rata-rata Nilai', 'width' => '8rem'],
                'development' => ['label' => 'Status Perkembangan', 'width' => '13rem'],
                'action' => ['label' => 'Aksi', 'width' => '8rem'],
            ],
        ];
    }

    public function show(Siswa $siswa)
    {
        /*
        |--------------------------------------------------------------------------
        | NILAI
        |--------------------------------------------------------------------------
        */

        $nilai = NilaiSiswa::with('mapel')
            ->where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | ABSENSI
        |--------------------------------------------------------------------------
        */

        $hadir = AbsensiSiswa::where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->where(
                'status',
                'hadir'
            )
            ->count();

        $izin = AbsensiSiswa::where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->where(
                'status',
                'izin'
            )
            ->count();

        $sakit = AbsensiSiswa::where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->where(
                'status',
                'sakit'
            )
            ->count();

        $alpha = AbsensiSiswa::where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->where(
                'status',
                'alpha'
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | PERKEMBANGAN
        |--------------------------------------------------------------------------
        */

        $perkembangan = PerkembanganSiswa::where(
                'siswa_id',
                $siswa->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->latest()
            ->first();

        return view('guru.kelas-saya.show',
            compact(
                'siswa',
                'nilai',
                'hadir',
                'izin',
                'sakit',
                'alpha',
                'perkembangan'
            )
        );
    }
}