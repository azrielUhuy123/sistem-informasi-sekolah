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

    public function index()
    {
        $data = PindahanPendaftar::latest()->paginate(20);

        return view('ppdb.pindahan.admin.pendaftar.index', compact('data'));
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

    public function verifikasi()
    {
        $data = PindahanPendaftar::with(['ayah', 'ibu'])
            ->whereIn('status', ['pending', 'verifikasi'])
            ->latest()
            ->paginate(20);

        return view('ppdb.pindahan.admin.pendaftar.verifikasi', compact('data'));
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
                !$pendaftar->printout_nisn ||
                !$pendaftar->raport ||
                !$pendaftar->akta_lahir ||
                !$pendaftar->kartu_keluarga
            ) {
                return ['error' => 'Seluruh 6 dokumen persyaratan siswa pindahan wajib tersedia sebelum diterima.'];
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
            ->route('tu.pindahan.pendaftar.show', $pendaftar)
            ->with('success', 'Pendaftar siswa pindahan berhasil ditolak.');

        if (!$emailSent) {
            $response->with('warning', 'Status berhasil diperbarui, tetapi email pemberitahuan tidak dapat dikirim.');
        }

        return $response;
    }

    public function diterima(Request $request)
    {
        $tahunAjaranId = $request->input('tahun_ajaran_id');
        $tahunAjaran = TahunAjaran::orderByDesc('id')->get();

        $data = PindahanPendaftar::query()
            ->with('siswa')
            ->where('status', 'diterima')
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('ppdb.pindahan.admin.pendaftar.diterima', compact('data', 'tahunAjaran', 'tahunAjaranId'));
    }

    public function ditolak()
    {
        $data = PindahanPendaftar::latest()->where('status', 'ditolak')->paginate(20);

        return view('ppdb.pindahan.admin.pendaftar.ditolak', compact('data'));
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

    public function daftarUlang()
    {
        $data = PindahanPendaftar::where('status', 'diterima')->paginate(20);

        return view('ppdb.pindahan.admin.pendaftar.daftar-ulang', compact('data'));
    }

    public function konfirmasiDaftarUlang(PindahanPendaftar $pendaftar)
    {
        $result = DB::transaction(function () use ($pendaftar) {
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
        $tahunAktif = TahunAjaran::aktif();

        $data = PindahanPendaftar::with(['siswa', 'siswa.penempatanAktif.kelas'])
            ->whereNotNull('siswa_id')
            ->whereHas('siswa')
            ->whereDoesntHave('siswa.penempatan', function ($q) use ($tahunAktif) {
                $q->where('tahun_ajaran_id', $tahunAktif->id)
                    ->whereNull('tanggal_keluar');
            })
            ->paginate(20);

        $kelas = Kelas::with(['kelasGrup.angkatan', 'kelasGrup.kelasMaster'])
            ->withCount([
                'penempatan as jumlah_siswa' => function ($q) use ($tahunAktif) {
                    $q->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereNull('tanggal_keluar');
                },
            ])
            ->whereHas('kelasGrup', fn ($q) => $q->whereNotNull('angkatan_id'))
            ->orderBy('nama_kelas')
            ->get();

        return view('ppdb.pindahan.admin.pendaftar.penempatan-kelas', compact('data', 'kelas'));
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

        $tahunAktif = TahunAjaran::aktif();

        PenempatanSiswa::updateOrCreate(
            ['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $tahunAktif->id],
            ['kelas_id' => $kelas->id, 'tanggal_masuk' => now(), 'tanggal_keluar' => null]
        );

        return back()->with('success', 'Penempatan kelas siswa pindahan berhasil');
    }

    private function generateNis(PindahanPendaftar $pendaftar): string
    {
        $tahunAjaran = TahunAjaran::findOrFail($pendaftar->tahun_ajaran_id);
        preg_match('/(\d{4})\/(\d{4})/', $tahunAjaran->tahun, $match);

        if (!$match) {
            throw new \Exception('Format tahun ajaran tidak valid.');
        }

        $prefix = substr($match[1], -2) . substr($match[2], -2);
        $tingkat = self::TINGKAT_MAP[$pendaftar->tingkat_tujuan] ?? 1;
        $prefixLengkap = $prefix . '.' . $tingkat . '.';

        $last = Siswa::where('nis', 'like', $prefixLengkap . '%')
            ->orderByDesc('nis')
            ->first();

        $urut = $last ? ((int) substr($last->nis, -3) + 1) : 1;

        return $prefixLengkap . str_pad($urut, 3, '0', STR_PAD_LEFT);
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
