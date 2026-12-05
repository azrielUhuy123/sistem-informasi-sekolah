<?php

namespace App\Http\Controllers\PPDB;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\PindahanDaftarUlangCredentialsMail;
use App\Mail\PindahanPendaftaranMail;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\PenempatanSiswa;
use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\NisGeneratorService;
use App\Services\CohortClassStructureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PindahanPendaftarController extends Controller
{
    private const TINGKAT_MAP = [
        'I' => 1,
        'II' => 2,
        'III' => 3,
        'IV' => 4,
        'V' => 5,
        'VI' => 6,
    ];

    public function index(Request $request)
    {
        return $this->pendaftarDirectory($request, 'all');
    }

    public function show(PindahanPendaftar $pendaftar)
    {
        return view('ppdb.pindahan.admin.pendaftar.show', compact('pendaftar'));
    }

    public function document(PindahanPendaftar $pendaftar, string $field)
    {
        abort_unless(in_array($field, [
            'surat_pindah',
            'surat_keluar_dapodik',
            'printout_nisn',
            'raport',
            'akta_lahir',
            'kartu_keluarga',
        ], true), 404);

        $path = $pendaftar->{$field};
        abort_unless(is_string($path) && $path !== '', 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $filename = 'pindahan-' . $pendaftar->id . '-' . $field . '.' . pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
        ]);
    }

    public function verifikasi(Request $request)
    {
        return $this->pendaftarDirectory($request, 'verification');
    }

    public function formVerifikasi(PindahanPendaftar $pendaftar)
    {
        return view('ppdb.pindahan.admin.pendaftar.verifikasi-form', compact('pendaftar'));
    }

    public function terima(PindahanPendaftar $pendaftar)
    {
        $result = DB::transaction(function () use ($pendaftar) {
            $pendaftar = PindahanPendaftar::whereKey($pendaftar->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($pendaftar->status, ['pending', 'verifikasi'], true)) {
                return ['error' => 'Pendaftar ini sudah memiliki keputusan.'];
            }

            if (
                !$pendaftar->surat_pindah ||
                !$pendaftar->surat_keluar_dapodik ||
                !$pendaftar->raport ||
                !$pendaftar->akta_lahir ||
                !$pendaftar->kartu_keluarga
            ) {
                return ['error' => 'Seluruh 5 berkas persyaratan siswa pindahan wajib tersedia sebelum diterima.'];
            }

            $setting = PindahanSetting::where('tahun_ajaran_id', $pendaftar->tahun_ajaran_id)
                ->where('status', 'dibuka')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$setting) {
                return ['error' => 'Konfigurasi Siswa Pindahan aktif untuk Tahun Ajaran pendaftar tidak ditemukan.'];
            }

            if ($setting->semester === 'genap' && $pendaftar->tingkat_tujuan === 'VI') {
                return ['error' => 'Mutasi masuk kelas VI tidak diperkenankan pada semester genap.'];
            }

            $rombelCount = Kelas::tingkat($pendaftar->tingkat_tujuan)->count();
            if ($rombelCount > 0) {
                $terisi = PenempatanSiswa::where('tahun_ajaran_id', $pendaftar->tahun_ajaran_id)
                    ->whereNull('tanggal_keluar')
                    ->whereHas('kelas', fn ($q) => $q->tingkat($pendaftar->tingkat_tujuan))
                    ->lockForUpdate()
                    ->count();

                if ($terisi >= ($rombelCount * 28)) {
                    return ['error' => 'Daya tampung rombel untuk tingkat kelas tujuan sudah penuh.'];
                }
            }

            $jumlahDiterima = PindahanPendaftar::where('tahun_ajaran_id', $pendaftar->tahun_ajaran_id)
                ->where('status', 'diterima')
                ->count();

            if ($jumlahDiterima >= (int) $setting->kuota) {
                return ['error' => 'Kuota Siswa Pindahan untuk periode ini telah penuh.'];
            }

            $pendaftar->update(['status' => 'diterima']);

            return ['pendaftar' => $pendaftar];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $pendaftar = $result['pendaftar'];
        $emailSent = $this->sendPindahanEmail($pendaftar);

        $response = back()->with('success', 'Pendaftar siswa pindahan berhasil diterima.');
        if (!$emailSent) {
            $response->with('warning', 'Status berhasil diperbarui, tetapi email pemberitahuan tidak dapat dikirim.');
        }

        return $response;
    }

    public function tolak(PindahanPendaftar $pendaftar)
    {
        $result = DB::transaction(function () use ($pendaftar) {
            $pendaftar = PindahanPendaftar::whereKey($pendaftar->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($pendaftar->status, ['pending', 'verifikasi'], true)) {
                return ['error' => 'Pendaftar ini sudah memiliki keputusan.'];
            }

            $pendaftar->update(['status' => 'ditolak']);

            return ['pendaftar' => $pendaftar];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $pendaftar = $result['pendaftar'];
        $emailSent = $this->sendPindahanEmail($pendaftar);

        $response = redirect()
            ->route('ppdb.pindahan.pendaftar.show', $pendaftar)
            ->with('success', 'Pendaftar siswa pindahan berhasil ditolak.');

        if (!$emailSent) {
            $response->with('warning', 'Status berhasil diperbarui, tetapi email pemberitahuan tidak dapat dikirim.');
        }

        return $response;
    }

    public function diterima(Request $request)
    {
        return $this->pendaftarDirectory($request, 'accepted');
    }

    public function ditolak(Request $request)
    {
        return $this->pendaftarDirectory($request, 'rejected');
    }

    public function resendEmailDiterima(Request $request, PindahanPendaftar $pendaftar)
    {
        if ($pendaftar->status !== 'diterima') {
            return response()->json([
                'success' => false,
                'message' => 'Email hanya dapat dikirim ulang untuk pendaftar berstatus diterima.',
            ], 409);
        }

        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $pendaftar->update(['email' => $validated['email']]);

        if (!$this->sendPindahanEmail($pendaftar)) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat email berhasil diperbarui, tetapi email pemberitahuan gagal dikirim.',
            ], 502);
        }

        return response()->json(['success' => true, 'message' => 'Email pemberitahuan berhasil dikirim.']);
    }

    public function daftarUlang(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'array'],
            'status.*' => ['string', 'in:belum,sudah,dikonfirmasi'],
        ]);
        $search = trim($validated['search'] ?? '');
        $selectedStatuses = array_values(array_unique(array_filter(
            $validated['status'] ?? [],
            static fn ($status): bool => is_string($status) && $status !== ''
        )));

        $query = PindahanPendaftar::query()
            ->where('status', 'diterima')
            ->when($selectedStatuses !== [], function ($query) use ($selectedStatuses) {
                $query->where(function ($query) use ($selectedStatuses) {
                    foreach ($selectedStatuses as $status) {
                        if ($status === 'belum') {
                            $query->orWhere(function ($query) {
                                $query->where('status_daftar_ulang', '!=', 'sudah')
                                    ->orWhereNull('status_daftar_ulang');
                            });
                        } elseif ($status === 'sudah') {
                            $query->orWhere(function ($query) {
                                $query->where('status_daftar_ulang', 'sudah')
                                    ->whereNull('siswa_id');
                            });
                        } else {
                            $query->orWhere(function ($query) {
                                $query->where('status_daftar_ulang', 'sudah')
                                    ->whereNotNull('siswa_id');
                            });
                        }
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
            ->latest();

        $data = $query->paginate(20)->withQueryString();

        return view('ppdb.pindahan.admin.pendaftar.daftar-ulang', [
            'data' => $data,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'statusOptions' => [
                ['value' => 'belum', 'label' => 'Belum Daftar Ulang'],
                ['value' => 'sudah', 'label' => 'Sudah Daftar Ulang'],
                ['value' => 'dikonfirmasi', 'label' => 'Disetujui'],
            ],
            'columns' => [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'birth_date' => ['label' => 'Tanggal Lahir', 'width' => '12rem'],
                'status' => ['label' => 'Status Daftar Ulang', 'width' => '15rem'],
                'action' => ['label' => 'Aksi', 'width' => '10rem'],
            ],
        ]);
    }

    public function konfirmasiDaftarUlang(
        PindahanPendaftar $pendaftar,
        CohortClassStructureService $classStructure
    )
    {
        $result = DB::transaction(function () use ($pendaftar, $classStructure) {
            $pendaftar = PindahanPendaftar::whereKey($pendaftar->getKey())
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
                ['tahun' => $tahunAwalAngkatan],
                ['keterangan' => 'Angkatan ' . $tahunAjaran->tahun]
            );
            $classStructure->ensureEntryGrade($angkatan);

            $nis = $this->generateNis($pendaftar);

            $user = User::create([
                'name' => $pendaftar->nama,
                'email' => $pendaftar->email,
                'username' => $nis,
                'password' => Hash::make(Str::random(64)),
                'role' => UserRole::MURID,
                'is_active' => false,
                'approval_status' => 'approved',
                'approved_at' => now(),
                'must_change_password' => true,
            ]);

            $resetUrl = route('password.reset', [
                'token' => Password::createToken($user),
                'email' => $user->email,
            ]);

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'angkatan_id' => $angkatan->id,
                'nama' => $pendaftar->nama,
                'nis' => $nis,
                'nisn' => $pendaftar->nisn_sekolah_asal,
                'jenis_kelamin' => $pendaftar->jenis_kelamin,
                'tanggal_lahir' => $pendaftar->tanggal_lahir,
                'alamat' => $pendaftar->alamat,
                'nama_wali' => optional($pendaftar->ayah)->nama,
                'telepon_wali' => $pendaftar->nomor_hp,
            ]);

            $user->update(['siswa_id' => $siswa->id]);
            $pendaftar->update(['status_daftar_ulang' => 'sudah', 'siswa_id' => $siswa->id]);

            return [
                'siswa_id' => $siswa->id,
                'credentials' => [
                    'recipient' => $pendaftar->email,
                    'student_name' => $pendaftar->nama,
                    'nis' => $nis,
                    'reset_url' => $resetUrl,
                ],
            ];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        if (isset($result['already_completed'])) {
            return back()->with('success', 'Akun siswa untuk daftar ulang ini sudah pernah dibuat.');
        }

        $mailFailed = false;
        try {
            Mail::to($result['credentials']['recipient'])->send(
                new PindahanDaftarUlangCredentialsMail(
                    $result['credentials']['student_name'],
                    $result['credentials']['nis'],
                    $result['credentials']['reset_url'],
                )
            );
        } catch (\Throwable $exception) {
            $mailFailed = true;
            Log::error('Email kredensial daftar ulang pindahan gagal dikirim.', [
                'pendaftar_id' => $pendaftar->getKey(),
                'exception' => get_class($exception),
            ]);
        }

        $response = back()->with('success', 'Daftar ulang berhasil dikonfirmasi.');
        if ($mailFailed) {
            $response->with('warning', 'Akun siswa berhasil dibuat, tetapi email informasi akun gagal dikirim.');
        }

        return $response;
    }

    public function penempatanKelas()
    {
        return redirect()->route('ppdb.penempatan-kelas.index', request()->query());
    }

    public function simpanPenempatanKelas(Request $request, PindahanPendaftar $pendaftar)
    {
        $request->validate(['kelas_id' => 'required|exists:kelas,id']);

        $siswa = $pendaftar->siswa;
        if (!$siswa) {
            return back()->with('error', 'Data siswa tidak ditemukan');
        }

        $kelas = Kelas::with(['kelasGrup.kelasMaster'])->findOrFail($request->kelas_id);

        if (!$kelas->kelasGrup || !$kelas->kelasGrup->kelasMaster) {
            return back()->with('error', 'Data kelas tidak valid.');
        }

        if ($kelas->kelasGrup->kelasMaster->tingkat !== $pendaftar->tingkat_tujuan) {
            return back()->with(
                'error',
                "Siswa pindahan hanya dapat ditempatkan pada kelas tingkat {$pendaftar->tingkat_tujuan}."
            );
        }

        $tahunAktif = TahunAjaran::aktif();

        PenempatanSiswa::updateOrCreate(
            ['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $tahunAktif->id],
            ['kelas_id' => $kelas->id, 'tanggal_masuk' => now(), 'tanggal_keluar' => null]
        );

        return back()->with('success', 'Penempatan kelas siswa pindahan berhasil');
    }

    private function pendaftarDirectory(Request $request, string $mode)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'array'],
            'status.*' => ['string', 'in:pending,verifikasi,diterima,ditolak'],
        ]);

        $search = trim($validated['search'] ?? '');
        $selectedStatuses = array_values(array_unique(array_filter(
            $validated['status'] ?? [],
            static fn ($status): bool => is_string($status) && $status !== ''
        )));
        if ($mode !== 'all') {
            $selectedStatuses = [];
        }

        $tahunAjaran = $mode === 'accepted' ? TahunAjaran::current() : null;
        $tahunAjaranId = $tahunAjaran?->id;

        $query = PindahanPendaftar::query()
            ->when($mode === 'verification', fn ($query) => $query->whereIn('status', ['pending', 'verifikasi']))
            ->when($mode === 'accepted', function ($query) use ($tahunAjaranId) {
                $query->with('siswa')
                    ->where('status', 'diterima')
                    ->where('tahun_ajaran_id', $tahunAjaranId);
            })
            ->when($mode === 'rejected', fn ($query) => $query->where('status', 'ditolak'))
            ->when($mode === 'all' && $selectedStatuses !== [], fn ($query) => $query->whereIn('status', $selectedStatuses))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('no_pendaftaran', 'like', '%' . $search . '%')
                        ->orWhere('nama', 'like', '%' . $search . '%')
                        ->orWhere('nik', 'like', '%' . $search . '%')
                        ->orWhere('nisn_sekolah_asal', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->latest();

        $data = $query->paginate(20)->withQueryString();
        $columns = $mode === 'accepted'
            ? [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'grade' => ['label' => 'Kelas Tujuan', 'width' => '10rem'],
                'reenrollment' => ['label' => 'Status Daftar Ulang', 'width' => '15rem'],
                'email' => ['label' => 'Email Pendaftar', 'width' => '20rem'],
                'action' => ['label' => 'Aksi', 'width' => '8rem'],
            ]
            : [
                'registration' => ['label' => 'No Pendaftaran', 'width' => '12rem'],
                'name' => ['label' => 'Nama'],
                'grade' => ['label' => 'Kelas Tujuan', 'width' => '10rem'],
                'date' => ['label' => 'Tanggal Pendaftaran', 'width' => '13rem'],
                'status' => ['label' => 'Status', 'width' => '12rem'],
                'action' => ['label' => 'Aksi', 'width' => '10rem'],
            ];

        return view('ppdb.pindahan.admin.pendaftar.index', [
            'data' => $data,
            'mode' => $mode,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'statusOptions' => [
                ['value' => 'pending', 'label' => 'Belum Diputuskan'],
                ['value' => 'verifikasi', 'label' => 'Tahap Verifikasi'],
                ['value' => 'diterima', 'label' => 'Diterima'],
                ['value' => 'ditolak', 'label' => 'Ditolak'],
            ],
            'tahunAjaran' => $tahunAjaran,
            'tahunAjaranId' => $tahunAjaranId,
            'columns' => $columns,
        ]);
    }

    private function generateNis(PindahanPendaftar $pendaftar): string
    {
        $nisService = app(NisGeneratorService::class);
        $tahunAjaran = TahunAjaran::findOrFail($pendaftar->tahun_ajaran_id);
        $tingkat = self::TINGKAT_MAP[$pendaftar->tingkat_tujuan] ?? 1;
        $prefixLengkap = $nisService->buildPrefixLengkap($tahunAjaran, $tingkat);
        $urut = $nisService->nextUrut($prefixLengkap);

        return $prefixLengkap . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    private function sendPindahanEmail(PindahanPendaftar $pendaftar): bool
    {
        if (empty($pendaftar->email)) {
            return false;
        }

        $statusUrl = URL::temporarySignedRoute(
            'ppdb.pindahan.status.link',
            now()->addDays(7),
            ['pendaftar' => $pendaftar->id]
        );

        try {
            Mail::to($pendaftar->email)->send(new PindahanPendaftaranMail($pendaftar, $statusUrl));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Email status Siswa Pindahan gagal dikirim.', [
                'pendaftar_id' => $pendaftar->id,
                'email' => $pendaftar->email,
                'status' => $pendaftar->status,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
