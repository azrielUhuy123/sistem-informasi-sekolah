<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Exports\MonthlyAttendanceRecapExport;
use App\Exports\SemesterAttendanceRecapExport;
use App\Models\AbsensiSiswa;
use App\Models\PengajuanJadwal;
use App\Models\HariSekolah;
use App\Models\NationalHoliday;
use App\Models\TahunAjaran;
use App\Services\MonthlyAttendanceRecapBuilder;
use App\Services\SemesterAttendanceRecapBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $guru = auth()->user()->guru;
        abort_unless($guru, 403);

        Carbon::setLocale('id');
        $namaHari = now()->translatedFormat('l');
        $today = now()->toDateString();

        $hari = HariSekolah::where(
            'nama',
            $namaHari
        )->first();

        $jadwals = PengajuanJadwal::with([
                'kelas',
                'mapel',
                'hari',
                'jamPelajaran',
            ])
            ->where(
                'guru_id',
                $guru->id
            )
            ->where(
                'hari_id',
                $hari?->id
            )
            ->whereIn(
                'status',
                ['approved', 'published']
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->orderBy('jam_pelajaran_id')
            ->get();

        $validated = $request->validate([
            'jadwal_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $requestedJadwalId = $validated['jadwal_id'] ?? null;
        $jadwal = ! is_null($requestedJadwalId)
            ? $jadwals->firstWhere('id', (int) $requestedJadwalId)
            : $jadwals->first();

        abort_if(! is_null($requestedJadwalId) && ! $jadwal, 404);

        $jadwalId = $jadwal?->id;
        $search = trim((string) ($validated['search'] ?? ''));
        $penempatan = collect();
        $absensiBySiswa = collect();

        if ($jadwal) {
            $query = $jadwal
                ->kelas
                ->siswaAktif(current_tahun_id())
                ->with('siswa')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->whereHas('siswa', function ($query) use ($search): void {
                        $query->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('nis', 'like', '%' . $search . '%');
                    });
                })
                ->orderBy('id');

            $penempatan = $query->paginate(50)->withQueryString();
            $pageStudentIds = $penempatan->getCollection()->pluck('siswa_id');

            if ($pageStudentIds->isNotEmpty()) {
                $absensiBySiswa = AbsensiSiswa::query()
                    ->where('jadwal_id', $jadwal->id)
                    ->whereDate('tanggal', $today)
                    ->whereIn('siswa_id', $pageStudentIds)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        $filterCriteria = [];
        if ($search !== '') {
            $filterCriteria[] = [
                'name' => 'search',
                'label' => 'Pencarian',
                'value' => $search,
            ];
        }
        if ($request->filled('jadwal_id') && $jadwal) {
            $filterCriteria[] = [
                'name' => 'jadwal_id',
                'label' => 'Jadwal',
                'value' => (string) $jadwal->id,
                'display' => $jadwal->kelas->nama_kelas_label
                    . ' · ' . $jadwal->mapel->nama_mapel
                    . ' · Jam ke-' . $jadwal->jamPelajaran->jam_ke,
            ];
        }
        $filterCriteria[] = [
            'name' => 'tanggal',
            'label' => 'Tanggal',
            'value' => $today,
            'display' => now()->translatedFormat('d F Y'),
            'removable' => false,
        ];

        return view('guru.absensi.index', compact(
            'jadwals',
            'jadwal',
            'jadwalId',
            'penempatan',
            'absensiBySiswa',
            'search',
            'today',
            'filterCriteria'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([

            'jadwal_id' => 'required|exists:pengajuan_jadwal,id',

            'tanggal' => 'required|date',

            'absensi' => 'required|array',
        ]);

        $guru = auth()->user()->guru;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI JADWAL MILIK GURU
        |--------------------------------------------------------------------------
        */

        $jadwal = PengajuanJadwal::where(
                'id',
                $request->jadwal_id
            )
            ->where(
                'guru_id',
                $guru->id
            )
            ->firstOrFail();

        foreach ($request->absensi as $siswaId => $a) {

            AbsensiSiswa::updateOrCreate(

                [
                    'jadwal_id' => $jadwal->id,

                    'siswa_id' => $siswaId,

                    'tanggal' => $request->tanggal,
                ],

                [
                    'kelas_id' => $jadwal->kelas_id,

                    'tahun_ajaran_id' => current_tahun_id(),

                    'status' => $a['status'],

                    'keterangan' => $a['keterangan'] ?? null,

                    'created_by' => auth()->id(),
                ]
            );
        }

        return back()->with(
            'success',
            'Absensi berhasil disimpan'
        );
    }

    public function rekap(Request $request)
    {
        $guru = auth()->user()->guru;

        /*
        |--------------------------------------------------------------------------
        | KELAS DIAMPU
        |--------------------------------------------------------------------------
        */

        $kelasDiampu = PengajuanJadwal::with([
                'kelas',
                'mapel',
                'hari',
                'jamPelajaran',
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

        $kelasId = $request->kelas_id
            ?? optional($kelasDiampu->first())->kelas_id;

        $mapelId = $request->mapel_id
            ?? optional($kelasDiampu->first())->mapel_id;

        $mode = $request->mode ?? 'semester';

        $bulan = $request->bulan ?? date('m');

        $tahun = $request->tahun ?? date('Y');

        $selected = $kelasDiampu->first(function ($item)
            use ($kelasId, $mapelId) {

            return
                $item->kelas_id == $kelasId
                &&
                $item->mapel_id == $mapelId;
        });

        $rekap = [];

        if ($selected) {

            $penempatan = $selected
                ->kelas
                ->siswaAktif()
                ->with('siswa')
                ->get();

            foreach ($penempatan as $p) {

                $siswa = $p->siswa;

                $query = AbsensiSiswa::where(
                        'siswa_id',
                        $siswa->id
                    )
                    ->where(
                        'kelas_id',
                        $kelasId
                    )
                    ->whereHas(
                        'jadwal',
                        function ($q) use ($mapelId) {

                            $q->where(
                                'mapel_id',
                                $mapelId
                            );

                        }
                    );


                /*
                |--------------------------------------------------------------------------
                | MODE BULANAN
                |--------------------------------------------------------------------------
                */

                if ($mode == 'bulanan') {

                    $query
                        ->whereMonth(
                            'tanggal',
                            $bulan
                        )
                        ->whereYear(
                            'tanggal',
                            $tahun
                        );
                }

                /*
                |--------------------------------------------------------------------------
                | MODE SEMESTER
                |--------------------------------------------------------------------------
                */

                elseif ($mode == 'semester') {

                    $query->where(
                        'tahun_ajaran_id',
                        current_tahun_id()
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | MODE TAHUNAN
                |--------------------------------------------------------------------------
                */

                elseif ($mode == 'tahunan') {

                    $query->whereYear(
                        'tanggal',
                        $tahun
                    );
                }

                $absensi = $query->get();

                $rekap[] = [

                    'siswa' => $siswa,

                    'hadir' => $absensi
                        ->where('status', 'hadir')
                        ->count(),

                    'izin' => $absensi
                        ->where('status', 'izin')
                        ->count(),

                    'sakit' => $absensi
                        ->where('status', 'sakit')
                        ->count(),

                    'alpha' => $absensi
                        ->where('status', 'alpha')
                        ->count(),

                ];
            }
        }

        return view('guru.absensi.rekap',
            compact(
                'kelasDiampu',
                'kelasId',
                'mapelId',
                'selected',
                'rekap',
                'bulan',
                'tahun',
                'mode'
            )
        );
    }

    public function edit(AbsensiSiswa $absensi)
    {
        return view('guru.absensi.edit',
            compact('absensi')
        );
    }

    public function update(
        Request $request,
        AbsensiSiswa $absensi
    ) {

        $absensi->update([

            'status' => $request->status,

            'keterangan' => $request->keterangan,
        ]);

        return redirect()
            ->route($this->assignmentRoutePrefix($request) . '.absensi.index')
            ->with(
                'success',
                'Absensi berhasil diperbarui'
            );
    }

    private function assignmentRoutePrefix(Request $request): string
    {
        return $request->session()->get('active_penugasan') === 'wali'
            ? 'walikelas'
            : 'guru-bidang';
    }
    
    public function exportPdf(Request $request)
    {
        $guru = auth()->user()->guru;

        /*
        |--------------------------------------------------------------------------
        | FILTER
        |--------------------------------------------------------------------------
        */

        $kelasId = $request->kelas_id;

        $mapelId = $request->mapel_id;

        $mode = $request->mode ?? 'semester';

        $bulan = $request->bulan ?? date('m');

        $tahun = $request->tahun ?? date('Y');

        /*
        |--------------------------------------------------------------------------
        | JADWAL
        |--------------------------------------------------------------------------
        */

        $selected = PengajuanJadwal::with([
                'kelas',
                'mapel',
                'hari',
                'jamPelajaran',
            ])
            ->where(
                'guru_id',
                $guru->id
            )
            ->where(
                'kelas_id',
                $kelasId
            )
            ->where(
                'mapel_id',
                $mapelId
            )
            ->whereIn(
                'status',
                ['approved', 'published']
            )
            ->firstOrFail();

        $kelas = $selected->kelas;

        $mapel = $selected->mapel;

        /*
        |--------------------------------------------------------------------------
        | SISWA
        |--------------------------------------------------------------------------
        */

        $penempatan = $kelas
            ->siswaAktif()
            ->with('siswa')
            ->get();

        $rekap = [];

        foreach ($penempatan as $p) {

            $siswa = $p->siswa;

            $query = AbsensiSiswa::where(
                    'siswa_id',
                    $siswa->id
                )
                ->where(
                    'kelas_id',
                    $kelasId
                );

            /*
            |--------------------------------------------------------------------------
            | MODE
            |--------------------------------------------------------------------------
            */

            if ($mode == 'bulanan') {

                $query
                    ->whereMonth(
                        'tanggal',
                        $bulan
                    )
                    ->whereYear(
                        'tanggal',
                        $tahun
                    );
            }

            elseif ($mode == 'semester') {

                $query->where(
                    'tahun_ajaran_id',
                    current_tahun_id()
                );
            }

            elseif ($mode == 'tahunan') {

                $query->whereYear(
                    'tanggal',
                    $tahun
                );
            }

            $absensi = $query->get();

            $rekap[] = [

                'siswa' => $siswa,

                'hadir' => $absensi
                    ->where('status', 'hadir')
                    ->count(),

                'izin' => $absensi
                    ->where('status', 'izin')
                    ->count(),

                'sakit' => $absensi
                    ->where('status', 'sakit')
                    ->count(),

                'alpha' => $absensi
                    ->where('status', 'alpha')
                    ->count(),

            ];
        }

        $pdf = Pdf::loadView(
            'guru.absensi.pdf',
            compact(
                'kelas',
                'mapel',
                'rekap',
                'mode',
                'bulan',
                'tahun'
            )
        );

        return $pdf->download(
            'rekap-absensi-'.$kelas->nama_kelas.'-'.$mapel->nama.'.pdf'
        );
    }
    private function waliKelas()
    {
        return WaliKelas::with('kelas')
            ->where(
                'guru_id',
                auth()->user()->guru->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->firstOrFail();
    }

    public function rekapBulanan(Request $request)
    {
        $filters = $this->validateMonthlyRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);

        $data = app(MonthlyAttendanceRecapBuilder::class)->build($guruId, $filters);

        return view('guru.absensi.rekap-bulanan', $data);
    }

    public function updateMonthlyAttendance(Request $request)
    {
        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:pengajuan_jadwal,id'],
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'kelas_id' => ['required', 'integer'],
            'mapel_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpha'])],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_unless(
            Carbon::parse($validated['tanggal'])->format('Y-m') === $validated['period'],
            422,
            'Tanggal absensi tidak sesuai dengan periode yang dipilih.'
        );

        $filters = $this->validateMonthlyRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);
        $context = app(MonthlyAttendanceRecapBuilder::class)->build($guruId, $filters, false);
        $selected = $context['selected'];
        abort_unless(
            $selected
                && (int) $selected->kelas_id === (int) $validated['kelas_id']
                && (int) $selected->mapel_id === (int) $validated['mapel_id'],
            403
        );
        abort_if(
            NationalHoliday::query()->whereDate('holiday_date', $validated['tanggal'])->exists(),
            422,
            'Absensi tidak dapat diubah pada hari libur nasional.'
        );

        $schedule = PengajuanJadwal::with('hari')
            ->whereKey($validated['jadwal_id'])
            ->where('guru_id', $guruId)
            ->where('kelas_id', $selected->kelas_id)
            ->where('mapel_id', $selected->mapel_id)
            ->whereIn('status', ['approved', 'published'])
            ->whereIn('tahun_ajaran_id', $context['periodAcademicIds'])
            ->firstOrFail();
        $weekdayNames = [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ];
        abort_unless(
            mb_strtolower(trim((string) $schedule->hari?->nama))
                === $weekdayNames[Carbon::parse($validated['tanggal'])->dayOfWeekIso],
            422,
            'Jadwal tidak sesuai dengan hari pada tanggal absensi.'
        );

        $activeYearId = $context['tahunAjaranAktif']?->id;
        abort_unless($activeYearId, 403);
        $studentIsActive = $selected->kelas
            ->siswaAktif($activeYearId)
            ->where('siswa_id', $validated['siswa_id'])
            ->exists();
        abort_unless($studentIsActive, 403);

        $attendance = AbsensiSiswa::firstOrNew([
            'jadwal_id' => $schedule->id,
            'siswa_id' => $validated['siswa_id'],
            'tanggal' => $validated['tanggal'],
        ]);
        $attendance->fill([
            'kelas_id' => $schedule->kelas_id,
            'tahun_ajaran_id' => $schedule->tahun_ajaran_id,
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);
        if (! $attendance->exists) {
            $attendance->created_by = auth()->id();
        }
        $attendance->save();

        return back()->with('success', 'Absensi berhasil diperbarui.');
    }

    public function exportMonthlyPdf(Request $request)
    {
        $filters = $this->validateMonthlyRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);
        $data = app(MonthlyAttendanceRecapBuilder::class)->build($guruId, $filters, false);
        $pdf = Pdf::loadView('guru.absensi.rekap-bulanan-pdf', $data)
            ->setPaper('a3', 'landscape');

        return $pdf->download('rekap-absensi-' . $data['period'] . '.pdf');
    }

    public function exportMonthlyExcel(Request $request)
    {
        $filters = $this->validateMonthlyRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);
        $data = app(MonthlyAttendanceRecapBuilder::class)->build($guruId, $filters, false);

        return Excel::download(
            new MonthlyAttendanceRecapExport($data['rekap'], $data['jumlahHari']),
            'rekap-absensi-' . $data['period'] . '.xlsx'
        );
    }

    private function validateMonthlyRecapFilters(Request $request): array
    {
        $periodOptions = app(MonthlyAttendanceRecapBuilder::class)->periodOptions();

        return $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'mapel_id' => ['nullable', 'integer'],
            'period' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', Rule::in($periodOptions)],
            'search' => ['nullable', 'string', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function rekapSemester(Request $request)
    {
        $filters = $this->validateSemesterRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);

        return view(
            'guru.absensi.rekap-semester',
            app(SemesterAttendanceRecapBuilder::class)->build($guruId, $filters)
        );
    }

    public function exportSemesterPdf(Request $request)
    {
        $filters = $this->validateSemesterRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);
        $data = app(SemesterAttendanceRecapBuilder::class)->build($guruId, $filters, false);
        $pdf = Pdf::loadView('guru.absensi.rekap-semester-pdf', $data)
            ->setPaper('a3', 'landscape');

        return $pdf->download(
            'rekap-absensi-semester-' . $data['semester'] . '-' . ($data['semesterYear'] ?? 'tahun') . '.pdf'
        );
    }

    public function exportSemesterExcel(Request $request)
    {
        $filters = $this->validateSemesterRecapFilters($request);
        $guruId = auth()->user()->guru?->id;
        abort_unless($guruId, 403);
        $data = app(SemesterAttendanceRecapBuilder::class)->build($guruId, $filters, false);

        return Excel::download(
            new SemesterAttendanceRecapExport($data['rekap'], $data['months']),
            'rekap-absensi-semester-' . $data['semester'] . '-' . ($data['semesterYear'] ?? 'tahun') . '.xlsx'
        );
    }

    private function validateSemesterRecapFilters(Request $request): array
    {
        $semesterOptions = array_keys(app(SemesterAttendanceRecapBuilder::class)->semesterOptions());

        return $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'mapel_id' => ['nullable', 'integer'],
            'semester' => ['nullable', 'string', Rule::in($semesterOptions)],
            'search' => ['nullable', 'string', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}