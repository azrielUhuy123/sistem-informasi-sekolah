<?php

namespace App\Http\Controllers\PPDB;

use App\Http\Controllers\Controller;
use App\Models\PpdbPendaftar;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\PenempatanSiswa;
use App\Models\PpdbSetting;
use App\Exports\PpdbDiterimaExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use App\Exports\RekapPpdbExport;
use App\Services\NisGeneratorService;
use App\Services\PpdbReportService;
use App\Services\CohortClassStructureService;
use App\Mail\PpdbDaftarUlangCredentialsMail;
use App\Mail\PpdbPendaftaranMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PendaftarController extends Controller
{
    public function index()
    {
        $data = PpdbPendaftar::latest()
            ->paginate(20);

        return view(
            'ppdb.pendaftar.index',
            compact('data')
        );
    }

    public function show(
        PpdbPendaftar $pendaftar
    )
    {
        return view(
            'ppdb.pendaftar.show',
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

    public function verifikasi()
    {
        $data = PpdbPendaftar::with([
            'ayah',
            'ibu'
        ])
        ->whereIn('status', ['pending', 'verifikasi'])
        ->latest()
        ->paginate(20);

        return view(
            'ppdb.pendaftar.verifikasi',
            compact('data')
        );
    }

    public function diterima(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
        ]);

        $tahunAjaranId = $validated['tahun_ajaran_id'] ?? null;
        $tahunAjaran = TahunAjaran::orderByDesc('id')->get();

        $data = PpdbPendaftar::query()
            ->with('siswa')
            ->where('status', 'diterima')
            ->when($tahunAjaranId, function ($query) use ($tahunAjaranId) {
                $query->where('tahun_ajaran_id', $tahunAjaranId);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view(
            'ppdb.pendaftar.diterima',
            compact('data', 'tahunAjaran', 'tahunAjaranId')
        );
    }

    public function exportDiterima(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
        ]);

        $tahunAjaran = TahunAjaran::findOrFail($validated['tahun_ajaran_id']);
        $tahunFile = str_replace('/', '-', $tahunAjaran->tahun);

        return Excel::download(
            new PpdbDiterimaExport($tahunAjaran->id),
            "data-diterima-{$tahunFile}.xlsx"
        );
    }

    public function excel(Request $request, PpdbReportService $reportService)
    {
        $filters = $this->validatedReportFilters($request);

        return Excel::download(
            new RekapPpdbExport($reportService->export($filters)),
            'rekap-ppdb.xlsx'
        );
    }

    public function pdf(Request $request, PpdbReportService $reportService)
    {
        $filters = $this->validatedReportFilters($request);

        return Pdf::loadView('ppdb.pendaftar.export-pdf', [
            'data' => $reportService->export($filters),
            'filters' => $filters,
        ])->download('rekap-ppdb.pdf');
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

    public function ditolak()
    {
        $data = PpdbPendaftar::latest()
            ->where('status', 'ditolak')
            ->paginate(20);

        return view(
            'ppdb.pendaftar.ditolak',
            compact('data')
        );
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
        return view(
            'ppdb.pendaftar.verifikasi-form',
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
            ->route(
                'tu.ppdb.pendaftar.show',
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
    public function daftarUlang()
    {
        $data = PpdbPendaftar::with(['siswa.user'])
            ->where('status', 'diterima')
            ->paginate(20);

        return view(
            'ppdb.pendaftar.daftar-ulang',
            compact('data')
        );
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

    public function generateNisIndex(Request $request, NisGeneratorService $nisService)
    {
        $semua = TahunAjaran::orderByDesc('id')->get();
        $tahunId = $request->input('tahun_ajaran_id', TahunAjaran::aktif()?->id);
        $tahun = $semua->firstWhere('id', (int) $tahunId);

        $preview = $tahun ? $nisService->preview($tahun) : [];
        $belumDitempatkan = $tahun ? $nisService->countBelumDitempatkan($tahun) : 0;

        return view('ppdb.pendaftar.generate-nis', compact(
            'semua',
            'tahun',
            'preview',
            'belumDitempatkan'
        ));
    }

    public function generateNisStore(Request $request, NisGeneratorService $nisService)
    {
        $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'konfirmasi' => ['required', 'accepted'],
        ]);

        $tahun = TahunAjaran::findOrFail($request->tahun_ajaran_id);

        $result = DB::transaction(fn () => $nisService->generateBatch($tahun));

        if ($result['generated'] === 0) {
            return back()->with('error', 'Tidak ada siswa yang siap di-generate NIS.');
        }

        $mailFailures = 0;
        $students = Siswa::with('user')
            ->whereIn('id', $result['generated_student_ids'])
            ->get();

        foreach ($students as $siswa) {
            $user = $siswa->user;
            if (! $user || ! $user->email) {
                $mailFailures++;
                Log::warning('Email aktivasi NIS PPDB tidak dikirim karena akun/email siswa tidak tersedia.', [
                    'siswa_id' => $siswa->id,
                ]);
                continue;
            }

            try {
                $resetUrl = route('password.reset', [
                    'token' => Password::createToken($user),
                    'email' => $user->email,
                ]);

                Mail::to($user->email)->send(new PpdbDaftarUlangCredentialsMail(
                    $siswa->nama,
                    (string) $siswa->nis,
                    $resetUrl,
                ));
            } catch (\Throwable $exception) {
                $mailFailures++;
                Log::error('Email aktivasi NIS PPDB gagal dikirim.', [
                    'siswa_id' => $siswa->id,
                    'exception' => get_class($exception),
                ]);
            }
        }

        $message = "NIS berhasil di-generate untuk {$result['generated']} siswa.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} siswa dilewati (NIS sudah ada).";
        }

        $response = back()->with('success', $message);
        if ($mailFailures > 0) {
            $response->with(
                'warning',
                "Email aktivasi gagal dikirim untuk {$mailFailures} akun. Operator dapat membuat kartu aktivasi dari Master Data Siswa."
            );
        }

        return $response;
    }

    public function penempatanKelas()
    {
        $tahunAktif = TahunAjaran::aktif();

        $data = PpdbPendaftar::with([
                'siswa',
                'siswa.penempatanAktif.kelas',
            ])
            ->whereNotNull('siswa_id')
            ->whereHas('siswa')
            ->whereDoesntHave('siswa.penempatan', function ($q) use ($tahunAktif) {
                $q->where('tahun_ajaran_id', $tahunAktif->id)
                ->whereNull('tanggal_keluar');
            })
            ->paginate(20);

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
            ->tingkat('I')
            ->orderBy('nama_kelas')
            ->get();

        return view(
            'ppdb.pendaftar.penempatan-kelas',
            compact(
                'data',
                'kelas'
            )
        );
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