<?php

namespace App\Http\Controllers\PPDB;

use App\Http\Controllers\Controller;
use App\Mail\PindahanDaftarUlangTokenMail;
use App\Mail\PindahanPendaftaranMail;
use App\Models\Kelas;
use App\Models\PenempatanSiswa;
use App\Models\PindahanOrangtua;
use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PindahanPublicController extends Controller
{
    public function informasi()
    {
        $tahunAjaranId = current_tahun_id();
        $setting = PindahanSetting::with('tahunAjaran')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->orderByDesc('id')
            ->first();

        return view('ppdb.pindahan.public.informasi', compact('setting'));
    }

    public function alur()
    {
        return view('ppdb.pindahan.public.alur');
    }

    public function create()
    {
        $tahunAjaranId = current_tahun_id();
        $setting = PindahanSetting::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('status', 'dibuka')
            ->orderByDesc('id')
            ->first();

        if (!$setting) {
            abort(403, 'Pendaftaran Siswa Pindahan sedang ditutup');
        }

        return view('ppdb.pindahan.public.form', compact('setting'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis_registrasi' => ['required', 'in:01,02,03'],
            'tingkat_tujuan' => ['required', 'in:I,II,III,IV,V,VI'],

            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'nik' => ['required', 'digits:16', 'unique:pindahan_pendaftar,nik'],
            'nomor_kk' => ['required', 'digits:16'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'nomor_akta' => ['nullable', 'string', 'max:30'],
            'agama' => ['required', 'in:Islam,Kristen Protestan,Kristen Katolik,Hindu,Buddha,Konghucu'],
            'kewarganegaraan' => ['required', 'in:Indonesia,WNA'],

            'provinsi' => ['required', 'string', 'max:100'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'rt' => ['required', 'digits_between:1,3'],
            'rw' => ['required', 'digits_between:1,3'],
            'alamat' => ['required', 'string', 'max:255'],

            'jenis_pendidikan_asal' => ['required', 'in:SD,MI,Paket A,Lainnya'],
            'nama_sekolah_asal' => ['required', 'string', 'max:150'],
            'nisn_sekolah_asal' => ['required', 'digits:10'],

            'nama_ayah' => ['required', 'string', 'max:100', 'regex:/^[\pL\s\'.-]+$/u'],
            'nik_ayah' => ['nullable', 'digits:16'],
            'tempat_lahir_ayah' => ['required', 'string', 'max:100'],
            'tanggal_lahir_ayah' => ['required', 'date'],
            'agama_ayah' => ['required', 'in:Islam,Kristen Protestan,Kristen Katolik,Hindu,Buddha,Konghucu'],
            'pendidikan_ayah' => ['required', 'in:Tidak/Belum Sekolah,SD,SMP,SMA/SMK,Diploma I,Diploma II,Diploma III,Diploma IV,Sarjana (S1),Magister (S2),Doktor (S3)'],
            'pekerjaan_ayah' => ['required', 'in:Tidak/Belum Bekerja,Mengurus Rumah Tangga (IRT),Petani,Nelayan,Buruh,Pedagang,Wiraswasta,Pegawai Swasta,Pegawai BUMN,PNS,TNI,POLRI,Guru,Dosen,Tenaga Kesehatan,Pengemudi/Ojek Online,Pensiunan,Lainnya'],
            'penghasilan_ayah' => ['nullable', 'in:<500.000,500.000-999.999,1.000.000-1.999.999,2.000.000-4.999.999,>5.000.000'],

            'nama_ibu' => ['required', 'string', 'max:100', 'regex:/^[\pL\s\'.-]+$/u'],
            'nik_ibu' => ['nullable', 'digits:16'],
            'tempat_lahir_ibu' => ['required', 'string', 'max:100'],
            'tanggal_lahir_ibu' => ['required', 'date'],
            'agama_ibu' => ['required', 'in:Islam,Kristen Protestan,Kristen Katolik,Hindu,Buddha,Konghucu'],
            'pendidikan_ibu' => ['required', 'in:Tidak/Belum Sekolah,SD,SMP,SMA/SMK,Diploma I,Diploma II,Diploma III,Diploma IV,Sarjana (S1),Magister (S2),Doktor (S3)'],
            'pekerjaan_ibu' => ['required', 'in:Tidak/Belum Bekerja,Mengurus Rumah Tangga (IRT),Petani,Nelayan,Buruh,Pedagang,Wiraswasta,Pegawai Swasta,Pegawai BUMN,PNS,TNI,POLRI,Guru,Dosen,Tenaga Kesehatan,Pengemudi/Ojek Online,Pensiunan,Lainnya'],
            'penghasilan_ibu' => ['nullable', 'in:<500.000,500.000-999.999,1.000.000-1.999.999,2.000.000-4.999.999,>5.000.000'],

            'nomor_hp' => ['required', 'regex:/^08\d{8,11}$/'],
            'email' => ['required', 'email', 'max:255'],
            'email_confirmation' => ['required', 'same:email'],

            'tinggi_badan' => ['required', 'numeric', 'decimal:0,1', 'min:30', 'max:250'],
            'berat_badan' => ['required', 'numeric', 'decimal:0,1', 'min:5', 'max:150'],
            'anak_ke' => ['required', 'integer', 'min:1', 'max:20'],
            'jumlah_saudara' => ['required', 'integer', 'min:0', 'max:20'],

            'surat_pindah' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'surat_keluar_dapodik' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'printout_nisn' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'raport' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'akta_lahir' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'kartu_keluarga' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:2048'],
            'declaration' => ['accepted'],
        ], [
            'jenis_registrasi.required' => 'Jenis registrasi peserta didik wajib dipilih.',
            'tingkat_tujuan.required' => 'Tingkat kelas tujuan wajib dipilih.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada pendaftaran siswa pindahan.',
            'nomor_kk.required' => 'Nomor KK wajib diisi.',
            'nomor_kk.digits' => 'Nomor KK harus terdiri dari 16 digit angka.',
            'nisn_sekolah_asal.required' => 'NISN wajib diisi.',
            'nisn_sekolah_asal.digits' => 'NISN harus terdiri dari 10 digit angka.',
            'surat_pindah.required' => 'Surat pindah dari sekolah wajib diunggah.',
            'surat_keluar_dapodik.required' => 'Print out surat keluar dari Dapodik wajib diunggah.',
            'printout_nisn.required' => 'Print out NISN wajib diunggah.',
            'raport.required' => 'Raport wajib diunggah.',
            'akta_lahir.required' => 'FC Akte kelahiran wajib diunggah.',
            'kartu_keluarga.required' => 'FC Kartu keluarga wajib diunggah.',
            'declaration.accepted' => 'Pernyataan wajib disetujui.',
        ]);

        $pendaftar = DB::transaction(function () use ($request) {
            $tahunAjaran = TahunAjaran::whereKey(current_tahun_id())
                ->lockForUpdate()
                ->firstOrFail();

            $setting = PindahanSetting::where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('status', 'dibuka')
                ->lockForUpdate()
                ->first();

            if (!$setting) {
                abort(403, 'Pendaftaran Siswa Pindahan sedang ditutup');
            }

            if ($setting->semester === 'genap' && $request->tingkat_tujuan === 'VI') {
                throw ValidationException::withMessages([
                    'tingkat_tujuan' => 'Mutasi masuk kelas VI tidak diperkenankan pada semester genap.',
                ]);
            }

            $rombelCount = Kelas::tingkat($request->tingkat_tujuan)->count();
            if ($rombelCount > 0) {
                $terisi = PenempatanSiswa::where('tahun_ajaran_id', $tahunAjaran->id)
                    ->whereNull('tanggal_keluar')
                    ->whereHas('kelas', fn ($q) => $q->tingkat($request->tingkat_tujuan))
                    ->lockForUpdate()
                    ->count();

                if ($terisi >= ($rombelCount * 28)) {
                    throw ValidationException::withMessages([
                        'tingkat_tujuan' => 'Daya tampung rombel untuk tingkat kelas yang dipilih sudah penuh.',
                    ]);
                }
            }

            $uploadedFiles = [];
            foreach ([
                'surat_pindah' => 'pindahan/surat_pindah',
                'surat_keluar_dapodik' => 'pindahan/dapodik',
                'printout_nisn' => 'pindahan/nisn',
                'raport' => 'pindahan/raport',
                'akta_lahir' => 'pindahan/akta',
                'kartu_keluarga' => 'pindahan/kk',
            ] as $field => $directory) {
                if ($request->hasFile($field)) {
                    $uploadedFiles[$field] = $request->file($field)->store($directory, 'local');
                }
            }

            $pendaftar = PindahanPendaftar::create([
                'no_pendaftaran' => $this->generateNoPendaftaran($tahunAjaran),
                'tanggal_pendaftaran' => now(),
                'status' => 'pending',
                'tahun_ajaran_id' => $tahunAjaran->id,
                'jenis_registrasi' => $request->jenis_registrasi,
                'tingkat_tujuan' => $request->tingkat_tujuan,
                'nama' => $request->nama,
                'jenis_kelamin' => $request->jenis_kelamin,
                'nomor_kk' => $request->nomor_kk,
                'tempat_lahir' => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
                'nomor_akta' => $request->nomor_akta,
                'agama' => $request->agama,
                'kewarganegaraan' => $request->kewarganegaraan ?? 'Indonesia',
                'nik' => $request->nik,
                'jenis_pendidikan_asal' => $request->jenis_pendidikan_asal,
                'nama_sekolah_asal' => $request->nama_sekolah_asal,
                'nisn_sekolah_asal' => $request->nisn_sekolah_asal,
                'alamat' => $request->alamat,
                'rt' => $request->rt,
                'rw' => $request->rw,
                'desa' => $request->desa,
                'kecamatan' => $request->kecamatan,
                'kabupaten' => $request->kabupaten,
                'provinsi' => $request->provinsi,
                'nomor_hp' => $request->nomor_hp,
                'email' => $request->email,
                'tinggi_badan' => $request->tinggi_badan,
                'berat_badan' => $request->berat_badan,
                'anak_ke' => $request->anak_ke,
                'jumlah_saudara' => $request->jumlah_saudara,
                'surat_pindah' => $uploadedFiles['surat_pindah'] ?? null,
                'surat_keluar_dapodik' => $uploadedFiles['surat_keluar_dapodik'] ?? null,
                'printout_nisn' => $uploadedFiles['printout_nisn'] ?? null,
                'raport' => $uploadedFiles['raport'] ?? null,
                'akta_lahir' => $uploadedFiles['akta_lahir'] ?? null,
                'kartu_keluarga' => $uploadedFiles['kartu_keluarga'] ?? null,
            ]);

            foreach (['ayah', 'ibu'] as $jenis) {
                PindahanOrangtua::create([
                    'pindahan_pendaftar_id' => $pendaftar->id,
                    'jenis' => $jenis,
                    'nama' => $request->{"nama_{$jenis}"},
                    'nik' => $request->{"nik_{$jenis}"},
                    'tempat_lahir' => $request->{"tempat_lahir_{$jenis}"},
                    'tanggal_lahir' => $request->{"tanggal_lahir_{$jenis}"},
                    'agama' => $request->{"agama_{$jenis}"},
                    'pendidikan' => $request->{"pendidikan_{$jenis}"},
                    'pekerjaan' => $request->{"pekerjaan_{$jenis}"},
                    'penghasilan' => $request->{"penghasilan_{$jenis}"},
                ]);
            }

            return $pendaftar;
        });

        $statusUrl = URL::temporarySignedRoute(
            'ppdb.pindahan.status.link',
            now()->addDays(7),
            ['pendaftar' => $pendaftar->id]
        );

        $buktiUrl = URL::temporarySignedRoute(
            'ppdb.pindahan.bukti',
            now()->addDays(7),
            ['no' => $pendaftar->no_pendaftaran]
        );

        $emailSent = $this->sendPindahanEmail($pendaftar, $statusUrl);

        $response = redirect($buktiUrl);

        if (!$emailSent) {
            $response->with('warning', 'Pendaftaran berhasil disimpan, tetapi email konfirmasi tidak dapat dikirim.');
        }

        return $response;
    }

    public function bukti($no)
    {
        $data = PindahanPendaftar::where('no_pendaftaran', $no)->firstOrFail();

        return view('ppdb.pindahan.public.bukti', compact('data'));
    }

    public function statusForm()
    {
        return view('ppdb.pindahan.public.status');
    }

    public function cekStatus(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
            'tanggal_lahir' => 'required|date',
        ]);

        $data = PindahanPendaftar::where('no_pendaftaran', $request->keyword)
            ->whereDate('tanggal_lahir', $request->tanggal_lahir)
            ->first();

        if (!$data) {
            return back()
                ->withInput()
                ->with('error', 'Data tidak dapat diverifikasi. Gunakan tautan status yang dikirim melalui email atau hubungi sekolah.');
        }

        return view('ppdb.pindahan.public.status', [
            'data' => $data,
            'viaLink' => false,
        ]);
    }

    public function statusByLink(PindahanPendaftar $pendaftar)
    {
        return view('ppdb.pindahan.public.status', [
            'data' => $pendaftar,
            'viaLink' => true,
        ]);
    }

    public function formDaftarUlang()
    {
        return view('ppdb.pindahan.public.daftar-ulang');
    }

    public function simpanDaftarUlang(Request $request)
    {
        $request->validate([
            'no_pendaftaran' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $pendaftar = PindahanPendaftar::query()
            ->where('no_pendaftaran', $request->input('no_pendaftaran'))
            ->whereDate('tanggal_lahir', $request->input('tanggal_lahir'))
            ->where('email', $request->input('email'))
            ->where('status', 'diterima')
            ->where(function ($query) {
                $query->whereNull('status_daftar_ulang')
                    ->orWhere('status_daftar_ulang', '!=', 'sudah');
            })
            ->first();

        if ($pendaftar) {
            $token = Str::random(48);
            $pendaftar->update([
                'daftar_ulang_token_hash' => hash('sha256', $token),
                'daftar_ulang_token_expires_at' => now()->addMinutes(30),
                'daftar_ulang_token_used_at' => null,
            ]);

            Mail::to($pendaftar->email)->send(
                new PindahanDaftarUlangTokenMail(
                    $pendaftar,
                    route('ppdb.pindahan.daftar-ulang.token', ['token' => $token])
                )
            );
        }

        return back()->with(
            'success',
            'Jika data cocok, tautan daftar ulang satu kali dikirim melalui email yang terdaftar.'
        );
    }

    public function daftarUlangTokenForm(string $token)
    {
        $hash = hash('sha256', $token);
        $pendaftar = PindahanPendaftar::query()
            ->where('daftar_ulang_token_hash', $hash)
            ->where('status', 'diterima')
            ->whereNull('daftar_ulang_token_used_at')
            ->where('daftar_ulang_token_expires_at', '>', now())
            ->first();

        abort_unless($pendaftar, 404, 'Tautan daftar ulang tidak valid atau telah kedaluwarsa.');

        return view('ppdb.pindahan.public.daftar-ulang-token', [
            'pendaftar' => $pendaftar,
            'token' => $token,
        ]);
    }

    public function konfirmasiDaftarUlangToken(Request $request, string $token)
    {
        $hash = hash('sha256', $token);

        $updated = DB::transaction(function () use ($hash) {
            $pendaftar = PindahanPendaftar::query()
                ->where('daftar_ulang_token_hash', $hash)
                ->where('status', 'diterima')
                ->whereNull('daftar_ulang_token_used_at')
                ->where('daftar_ulang_token_expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$pendaftar) {
                return false;
            }

            $pendaftar->update([
                'status_daftar_ulang' => 'sudah',
                'tanggal_daftar_ulang' => now(),
                'daftar_ulang_token_used_at' => now(),
                'daftar_ulang_token_hash' => null,
            ]);

            return true;
        });

        if (!$updated) {
            return redirect()->route('ppdb.pindahan.daftar-ulang')
                ->with('error', 'Tautan daftar ulang tidak valid, telah kedaluwarsa, atau sudah digunakan.');
        }

        return redirect()->route('ppdb.pindahan.daftar-ulang')
            ->with('success', 'Daftar ulang berhasil dikonfirmasi.');
    }

    private function generateNoPendaftaran(TahunAjaran $tahunAjaran): string
    {
        $prefix = 'PIND-' . $tahunAjaran->tahun . '-';
        $lastSequence = PindahanPendaftar::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('no_pendaftaran', 'like', $prefix . '%')
            ->pluck('no_pendaftaran')
            ->map(function ($registrationNumber) use ($prefix) {
                $sequence = substr($registrationNumber, strlen($prefix));

                return ctype_digit($sequence) ? (int) $sequence : 0;
            })
            ->max() ?? 0;

        return $prefix . str_pad($lastSequence + 1, 3, '0', STR_PAD_LEFT);
    }

    private function sendPindahanEmail(PindahanPendaftar $pendaftar, string $statusUrl): bool
    {
        if (empty($pendaftar->email)) {
            return false;
        }

        try {
            Mail::to($pendaftar->email)->send(new PindahanPendaftaranMail($pendaftar, $statusUrl));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Email Siswa Pindahan gagal dikirim.', [
                'pendaftar_id' => $pendaftar->id,
                'email' => $pendaftar->email,
                'status' => $pendaftar->status,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
