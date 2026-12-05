<?php

namespace App\Http\Controllers\PPDB;

use App\Http\Controllers\Controller;
use App\Models\PpdbPendaftar;
use App\Models\PindahanPendaftar;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\PenempatanSiswa;
use App\Models\PpdbSetting;
use App\Exports\PpdbDiterimaExport;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use App\Exports\RekapPpdbExport;
use App\Services\PpdbReportService;
use App\Services\CohortClassStructureService;
use App\Mail\PpdbPendaftaranMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PendaftarController extends Controller
{
    public function index(Request $request)
    {
        return $this->directory($request, 'all');
    }

    public function show(
        PpdbPendaftar $pendaftar
    )
    {
        return view('ppdb.pendaftar.show',
            compact('pendaftar')
        );
    }

    public function document(PpdbPendaftar $pendaftar, string $field)
    {
        abort_unless(in_array($field, [
            'kartu_keluarga',
            'ktp',
            'ijazah',
            'akta_lahir',
            'kartu_kip',
            'foto',
        ], true), 404);

        $path = $pendaftar->{$field};
        abort_unless(is_string($path) && $path !== '', 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $filename = 'ppdb-'.$pendaftar->id.'-'.$field.'.'.pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
        ]);
    }

    public function verifikasi(Request $request)
    {
        return $this->directory($request, 'verification');
    }

    public function diterima(Request $request)
    {
        return $this->directory($request, 'accepted');
    }

    public function exportDiterima(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $tahunAjaran = TahunAjaran::current();
        if (! $tahunAjaran) {
            return back()->with('error', 'Tahun ajaran aktif belum ditetapkan.');
        }

        $tahunFile = str_replace('/', '-', $tahunAjaran->tahun);
        $search = trim($validated['search'] ?? '');

        return Excel::download(
            new PpdbDiterimaExport($tahunAjaran->id, $search),
            "data-diterima-{$tahunFile}.xlsx"
        );
    }

    public function excel(Request $request, PpdbReportService $reportService)
    {
        $filters = $this->validatedReportFilters($request);

        return Excel::download(
            new RekapPpdbExport($reportService->export($filters)),
            'rekap-operator.ppdb.xlsx'
        );
    }

    public function pdf(Request $request, PpdbReportService $reportService)
    {
        $filters = $this->validatedReportFilters($request);

        return Pdf::loadView('ppdb.pendaftar.export-pdf', [
            'data' => $reportService->export($filters),
            'filters' => $filters,
        ])->download('rekap-operator.ppdb.pdf');
    }

    public function resendEmailDiterima(Request $request, PpdbPendaftar $pendaftar)
    {
        if ($pendaftar->status !== 'diterima') {
            return response()->json([
                'success' => false,
                'message' => 'Email hanya dapat dikirim ulang untuk pendaftar berstatus diterima.',
            ], 409);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $pendaftar->update([
            'email' => $validated['email'],
        ]);

        if (!$this->sendPpdbEmail($pendaftar)) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat email berhasil diperbarui, tetapi email pemberitahuan gagal dikirim.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Email pemberitahuan berhasil dikirim.',
        ]);
    }

    public function ditolak(Request $request)
    {
        return $this->directory($request, 'rejected');
    }

    private function directory(Request $request, string $mode)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $statuses = is_array($value) ? $value : [$value];
                    foreach ($statuses as $status) {
                        if (!in_array($status, ['pending', 'verifikasi', 'diterima', 'ditolak'], true)) {
                            $fail('Status pendaftar tidak valid.');
                            return;
                        }
                    }
                },
            ],
            'status.*' => ['string', 'in:pending,verifikasi,diterima,ditolak'],
        ]);

        $search = trim($validated['search'] ?? '');
        $statusInput = $validated['status'] ?? [];
        $selectedStatuses = is_array($statusInput) ? $statusInput : [$statusInput];
        $selectedStatuses = array_values(array_unique(array_filter(
            $selectedStatuses,
            static fn ($status): bool => is_string($status) && $status !== ''
        )));
        if ($mode !== 'all') {
            $selectedStatuses = [];
        }
        $tahunAjaran = $mode === 'accepted' ? TahunAjaran::current() : null;
        $tahunAjaranId = $tahunAjaran?->id;

        $query = PpdbPendaftar::query()
            ->when($mode === 'verification', function ($query) {
                $query->whereIn('status', ['pending', 'verifikasi']);
            })
            ->when($mode === 'accepted', function ($query) use ($tahunAjaranId) {
                $query->with('siswa')
                    ->where('status', 'diterima')
                    ->where('tahun_ajaran_id', $tahunAjaranId);
            })
            ->when($mode === 'rejected', function ($query) {
                $query->where('status', 'ditolak');
            })
            ->when($mode === 'all' && $selectedStatuses !== [], function ($query) use ($selectedStatuses) {
                $query->whereIn('status', $selectedStatuses);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('no_pendaftaran', 'like', '%' . $search . '%')
                        ->orWhere('nama', 'like', '%' . $search . '%')
                        ->orWhere('nik', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->latest();

        if ($mode === 'verification') {
            $query->with(['ayah', 'ibu']);
        }

        $data = $query->paginate(20)->withQueryString();
        $columns = $mode === 'accepted'
            ? [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'gender' => ['label' => 'Jenis Kelamin', 'width' => '10rem'],
                'email' => ['label' => 'Email Pendaftar', 'width' => '20rem'],
                'action' => ['label' => 'Aksi', 'width' => '7rem'],
            ]
            : [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'gender' => ['label' => 'Jenis Kelamin', 'width' => '10rem'],
                'date' => ['label' => 'Tanggal Pendaftaran', 'width' => '13rem'],
                'status' => ['label' => 'Status', 'width' => '12rem'],
                'action' => ['label' => 'Aksi', 'width' => '10rem'],
            ];
        $statusOptions = [
            ['value' => 'pending', 'label' => 'Belum Diputuskan'],
            ['value' => 'verifikasi', 'label' => 'Tahap Verifikasi (Data Lama)'],
            ['value' => 'diterima', 'label' => 'Diterima'],
            ['value' => 'ditolak', 'label' => 'Ditolak'],
        ];

        return view('ppdb.pendaftar.index', [
            'data' => $data,
            'mode' => $mode,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'statusOptions' => $statusOptions,
            'tahunAjaran' => $tahunAjaran,
            'tahunAjaranId' => $tahunAjaranId,
            'columns' => $columns,
        ]);
    }

    public function terima(PpdbPendaftar $pendaftar)
    {
        $result = DB::transaction(function () use ($pendaftar) {
            $pendaftar = PpdbPendaftar::whereKey($pendaftar->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($pendaftar->status, ['pending', 'verifikasi'], true)) {
                return ['error' => 'Pendaftar ini sudah memiliki keputusan.'];
            }

            if (
                !$pendaftar->kartu_keluarga ||
                !$pendaftar->ktp ||
                !$pendaftar->foto
            ) {
                return ['error' => 'Kartu keluarga, KTP orang tua, dan foto wajib tersedia sebelum pendaftar diterima.'];
            }

            $setting = PpdbSetting::where('tahun_ajaran_id', $pendaftar->tahun_ajaran_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$setting) {
                return ['error' => 'Konfigurasi PPDB untuk Tahun Ajaran pendaftar tidak ditemukan.'];
            }

            $jumlahDiterima = PpdbPendaftar::where('tahun_ajaran_id', $pendaftar->tahun_ajaran_id)
                ->where('status', 'diterima')
                ->count();

            if ($jumlahDiterima >= (int) $setting->kuota) {
                return ['error' => 'Kuota PPDB untuk tahun ajaran ini telah penuh.'];
            }

            $pendaftar->update([
                'status' => 'diterima',
            ]);

            return ['pendaftar' => $pendaftar];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $pendaftar = $result['pendaftar'];

        $emailSent = $this->sendPpdbEmail($pendaftar);

        $response = back()->with(
            'success',
            'Pendaftar berhasil diterima.'
        );

        if (!$emailSent) {
            $response->with(
                'warning',
                'Status berhasil diperbarui, tetapi email pemberitahuan tidak dapat dikirim.'
            );
        }

        return $response;
    }

    public function formVerifikasi(
        PpdbPendaftar $pendaftar
    )
    {
        return view('ppdb.pendaftar.verifikasi-form',
            compact('pendaftar')
        );
    }
    public function tolak(PpdbPendaftar $pendaftar)
    {
        $result = DB::transaction(function () use ($pendaftar) {
            $pendaftar = PpdbPendaftar::whereKey($pendaftar->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($pendaftar->status, ['pending', 'verifikasi'], true)) {
                return ['error' => 'Pendaftar ini sudah memiliki keputusan.'];
            }

            $pendaftar->update([
                'status' => 'ditolak',
            ]);

            return ['pendaftar' => $pendaftar];
        });

        if (isset($result['error'])) {
            return back()->with(
                'error',
                $result['error']
            );
        }

        $pendaftar = $result['pendaftar'];

        $emailSent = $this->sendPpdbEmail($pendaftar);

        $response = redirect()
            ->route('ppdb.pendaftar.show',
                $pendaftar
            )
            ->with(
                'success',
                'Pendaftar berhasil ditolak.'
            );

        if (!$emailSent) {
            $response->with(
                'warning',
                'Status berhasil diperbarui, tetapi email pemberitahuan tidak dapat dikirim.'
            );
        }

        return $response;
    }

    private function sendPpdbEmail(
        PpdbPendaftar $pendaftar,
        ?string $actionUrl = null
    ): bool
    {
        if (empty($pendaftar->email)) {
            return false;
        }

        $statusUrl = $actionUrl ?? URL::temporarySignedRoute(
            'ppdb.status.link',
            now()->addDays(7),
            ['pendaftar' => $pendaftar->id]
        );

        try {
            Mail::to($pendaftar->email)
                ->send(new PpdbPendaftaranMail($pendaftar, $statusUrl));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Email status PPDB gagal dikirim.', [
                'pendaftar_id' => $pendaftar->id,
                'email' => $pendaftar->email,
                'status' => $pendaftar->status,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
    public function daftarUlang(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'array'],
            'status.*' => ['string', 'in:belum,menunggu_konfirmasi,dikonfirmasi'],
        ]);
        $search = trim($validated['search'] ?? '');
        $selectedStatuses = array_values(array_unique($validated['status'] ?? []));

        $data = PpdbPendaftar::query()
            ->where('status', 'diterima')
            ->when($selectedStatuses !== [], function ($query) use ($selectedStatuses) {
                $query->where(function ($query) use ($selectedStatuses) {
                    foreach ($selectedStatuses as $status) {
                        $query->orWhere(function ($query) use ($status) {
                            if ($status === 'belum') {
                                $query->where(function ($query) {
                                    $query->whereNull('status_daftar_ulang')
                                        ->orWhere('status_daftar_ulang', '!=', 'sudah');
                                });
                            } elseif ($status === 'menunggu_konfirmasi') {
                                $query->where('status_daftar_ulang', 'sudah')
                                    ->whereNull('siswa_id');
                            } else {
                                $query->where('status_daftar_ulang', 'sudah')
                                    ->whereNotNull('siswa_id');
                            }
                        });
                    }
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('no_pendaftaran', 'like', '%' . $search . '%')
                        ->orWhere('nama', 'like', '%' . $search . '%')
                        ->orWhere('tanggal_lahir', 'like', '%' . $search . '%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('ppdb.pendaftar.daftar-ulang', [
            'data' => $data,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'statusOptions' => [
                ['value' => 'belum', 'label' => 'Belum Daftar Ulang'],
                ['value' => 'menunggu_konfirmasi', 'label' => 'Sudah Daftar Ulang'],
                ['value' => 'dikonfirmasi', 'label' => 'Disetujui'],
            ],
            'columns' => [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'birth_date' => ['label' => 'Tanggal Lahir', 'width' => '12rem'],
                'status' => ['label' => 'Status', 'width' => '15rem'],
                'action' => ['label' => 'Aksi', 'width' => '12rem'],
            ],
        ]);
    }

    public function konfirmasiDaftarUlang(
        PpdbPendaftar $pendaftar,
        CohortClassStructureService $classStructure
    )
    {
        $result = DB::transaction(function () use ($pendaftar, $classStructure) {
            $pendaftar = PpdbPendaftar::whereKey($pendaftar->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($pendaftar->status !== 'diterima') {
                return ['error' => 'Pendaftar belum diterima.'];
            }

            if ($pendaftar->status_daftar_ulang !== 'sudah') {
                return ['error' => 'Daftar ulang belum dilakukan oleh orang tua atau wali.'];
            }

            if ($pendaftar->siswa_id) {
                return ['already_completed' => true];
            }

            $tahunAjaran = TahunAjaran::findOrFail($pendaftar->tahun_ajaran_id);
            $tahunAwalAngkatan = (int) explode('/', $tahunAjaran->tahun, 2)[0];

            $angkatan = Angkatan::firstOrCreate(
                [
                    'tahun' => $tahunAwalAngkatan
                ],
                [
                    'keterangan' => 'Angkatan ' . $tahunAjaran->tahun
                ]
            );
            $classStructure->ensureEntryGrade($angkatan);

            $tempUsername = $pendaftar->no_pendaftaran ?: ('ppdb-' . $pendaftar->id);

            /*
            |--------------------------------------------------------------------------
            | Buat Akun User (username sementara, akses tetap via NIS setelah generate)
            |--------------------------------------------------------------------------
            */

            $user = User::create([

                'name' => $pendaftar->nama,

                'email' => $pendaftar->email,

                'username' => $tempUsername,

                'password' => Hash::make(Str::random(64)),

                'role' => UserRole::MURID,

                'is_active' => false,

                'approval_status' => 'approved',

                'approved_at' => now(),
                'must_change_password' => true,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Buat Data Siswa (NIS belum digenerate, menunggu penempatan kelas & batch)
            |--------------------------------------------------------------------------
            */

            $siswa = Siswa::create([

                'user_id' => $user->id,

                'angkatan_id' => $angkatan->id,

                'nama' => $pendaftar->nama,

                'nis' => null,

                'nisn' => null,

                'jenis_kelamin' => $pendaftar->jenis_kelamin,

                'tanggal_lahir' => $pendaftar->tanggal_lahir,

                'alamat' => $pendaftar->alamat,

                'nama_wali' => optional($pendaftar->ayah)->nama,

                'telepon_wali' => $pendaftar->nomor_hp ?: $pendaftar->hp_ayah,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Hubungkan User <-> Siswa
            |--------------------------------------------------------------------------
            */

            $user->update([
                'siswa_id' => $siswa->id,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Update PPDB
            |--------------------------------------------------------------------------
            */

            $pendaftar->update([

                'status_daftar_ulang' => 'sudah',
                'siswa_id' => $siswa->id,
            ]);

            return [
                'siswa_id' => $siswa->id,
            ];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        if (isset($result['already_completed'])) {
            return back()->with(
                'success',
                'Akun siswa untuk daftar ulang ini sudah pernah dibuat.'
            );
        }

        return back()->with(
            'success',
            'Daftar ulang berhasil dikonfirmasi.'
        );
    }

    public function penempatanKelas(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'array'],
            'source.*' => ['string', 'in:ppdb,pindahan'],
        ]);
        $search = trim($validated['search'] ?? '');
        $selectedSources = array_values(array_unique($validated['source'] ?? []));
        $user = $request->user();
        $canPlacePpdb = $user->hasFeature('operator.ppdb.class_placement');
        $canPlacePindahan = $user->hasFeature('operator.ppdb.pindahan_class_placement');
        $allowedSources = array_values(array_filter([
            $canPlacePpdb ? 'ppdb' : null,
            $canPlacePindahan ? 'pindahan' : null,
        ]));

        abort_if(
            array_diff($selectedSources, $allowedSources) !== [],
            403,
            'Filter asal pendaftar tidak diizinkan.'
        );

        $includePpdb = $canPlacePpdb
            && ($selectedSources === [] || in_array('ppdb', $selectedSources, true));
        $includePindahan = $canPlacePindahan
            && ($selectedSources === [] || in_array('pindahan', $selectedSources, true));
        $tahunAktif = TahunAjaran::aktif();
        $data = collect();

        if ($includePpdb) {
            $ppdbPendaftar = PpdbPendaftar::with('siswa')
                ->whereNotNull('siswa_id')
                ->whereHas('siswa')
                ->whereDoesntHave('siswa.penempatan', function ($q) use ($tahunAktif) {
                    $q->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereNull('tanggal_keluar');
                })
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('no_pendaftaran', 'like', '%' . $search . '%')
                            ->orWhere('nama', 'like', '%' . $search . '%');
                    });
                })
                ->get()
                ->map(fn (PpdbPendaftar $pendaftar) => (object) [
                    'source' => 'ppdb',
                    'source_label' => 'PPDB',
                    'no_pendaftaran' => $pendaftar->no_pendaftaran,
                    'nama' => $pendaftar->nama,
                    'tingkat_tujuan' => 'I',
                    'siswa' => $pendaftar->siswa,
                    'store_url' => route('ppdb.penempatan-kelas.simpan', $pendaftar),
                ]);

            $data = $data->concat($ppdbPendaftar);
        }

        if ($includePindahan) {
            $pindahanPendaftar = PindahanPendaftar::with('siswa')
                ->whereNotNull('siswa_id')
                ->whereHas('siswa')
                ->whereDoesntHave('siswa.penempatan', function ($q) use ($tahunAktif) {
                    $q->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereNull('tanggal_keluar');
                })
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('no_pendaftaran', 'like', '%' . $search . '%')
                            ->orWhere('nama', 'like', '%' . $search . '%');
                    });
                })
                ->get()
                ->map(fn (PindahanPendaftar $pendaftar) => (object) [
                    'source' => 'pindahan',
                    'source_label' => 'Pindahan',
                    'no_pendaftaran' => $pendaftar->no_pendaftaran,
                    'nama' => $pendaftar->nama,
                    'tingkat_tujuan' => $pendaftar->tingkat_tujuan,
                    'siswa' => $pendaftar->siswa,
                    'store_url' => route('ppdb.pindahan.penempatan-kelas.simpan', $pendaftar),
                ]);

            $data = $data->concat($pindahanPendaftar);
        }

        $data = $data->sortBy(fn ($item) => mb_strtolower($item->nama))->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $data = new LengthAwarePaginator(
            $data->slice(($page - 1) * $perPage, $perPage)->values(),
            $data->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        $kelas = Kelas::with([
                'kelasGrup.angkatan',
                'kelasGrup.kelasMaster',
            ])
            ->withCount([
                'penempatan as jumlah_siswa' => function ($q) use ($tahunAktif) {
                    $q->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereNull('tanggal_keluar');
                }
            ])
            ->whereHas('kelasGrup', function ($q) {
                $q->whereNotNull('angkatan_id');
            })
            ->orderBy('nama_kelas')
            ->get();

        return view('ppdb.pendaftar.penempatan-kelas', [
            'data' => $data,
            'kelas' => $kelas,
            'search' => $search,
            'selectedSources' => $selectedSources,
            'sourceOptions' => collect([
                ['value' => 'ppdb', 'label' => 'PPDB'],
                ['value' => 'pindahan', 'label' => 'Pindahan'],
            ])->filter(fn ($option) => in_array($option['value'], $allowedSources, true))
                ->values()
                ->all(),
            'columns' => [
                'source' => ['label' => 'Asal', 'width' => '8rem'],
                'registration' => ['label' => 'No. Pendaftaran', 'width' => '14rem'],
                'name' => ['label' => 'Nama'],
                'target_grade' => ['label' => 'Tingkat', 'width' => '8rem'],
                'placement' => ['label' => 'Penempatan', 'width' => '18rem'],
            ],
        ]);
    }

    public function simpanPenempatanKelas(Request $request, PpdbPendaftar $pendaftar)
    {
        $request->validate([
            'kelas_id' => 'required|exists:kelas,id'
        ]);

        $siswa = $pendaftar->siswa;

        if (!$siswa) {
            return back()->with('error', 'Data siswa tidak ditemukan');
        }

        $kelas = Kelas::with(['kelasGrup.kelasMaster'])
            ->findOrFail($request->kelas_id);

        if (
            !$kelas->kelasGrup ||
            !$kelas->kelasGrup->kelasMaster ||
            $kelas->kelasGrup->kelasMaster->tingkat !== 'I'
        ) {
            return back()->with('error', 'Siswa PPDB hanya dapat ditempatkan pada kelas tingkat I.');
        }

        if (
            !$kelas->kelasGrup->angkatan_id ||
            (int) $kelas->kelasGrup->angkatan_id !== (int) $siswa->angkatan_id
        ) {
            return back()->with('error', 'Angkatan kelas tidak sesuai dengan angkatan siswa.');
        }

        $tahunAktif = TahunAjaran::aktif();

        PenempatanSiswa::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tahun_ajaran_id' => $tahunAktif->id,
            ],
            [
                'kelas_id' => $kelas->id,
                'tanggal_masuk' => now(),
                'tanggal_keluar' => null,
            ]
        );

        return back()->with(
            'success',
            'Penempatan kelas berhasil'
        );
    }

    private function validatedReportFilters(Request $request): array
    {
        return $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'status' => ['nullable', 'string', 'in:pending,verifikasi,diterima,ditolak'],
            'jenis_kelamin' => ['nullable', 'string', 'in:L,P'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }
}