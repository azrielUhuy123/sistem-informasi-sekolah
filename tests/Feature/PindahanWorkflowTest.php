<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PindahanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_register_siswa_pindahan_with_required_documents(): void
    {
        Storage::fake('local');
        Mail::fake();

        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'status' => 'aktif',
        ]);

        PindahanSetting::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => 'ganjil',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'kuota' => 15,
            'status' => 'dibuka',
        ]);

        $response = $this->post(route('ppdb.pindahan.store'), [
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'III',
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'nik' => '1234567890123456',
            'nomor_kk' => '6543210987654321',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2017-05-10',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'provinsi' => 'Jawa Barat',
            'kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'desa' => 'Dago',
            'rt' => '01',
            'rw' => '02',
            'alamat' => 'Jl. Dago No. 10',
            'jenis_pendidikan_asal' => 'SD',
            'nama_sekolah_asal' => 'SDN 01 Bandung',
            'nisn_sekolah_asal' => '0123456789',
            'nama_ayah' => 'Ahmad Santoso',
            'tempat_lahir_ayah' => 'Bandung',
            'tanggal_lahir_ayah' => '1985-01-01',
            'agama_ayah' => 'Islam',
            'pendidikan_ayah' => 'Sarjana (S1)',
            'pekerjaan_ayah' => 'Pegawai Swasta',
            'nama_ibu' => 'Siti Aminah',
            'tempat_lahir_ibu' => 'Bandung',
            'tanggal_lahir_ibu' => '1987-02-02',
            'agama_ibu' => 'Islam',
            'pendidikan_ibu' => 'SMA/SMK',
            'pekerjaan_ibu' => 'Mengurus Rumah Tangga (IRT)',
            'nomor_hp' => '081234567890',
            'email' => 'budi@example.com',
            'email_confirmation' => 'budi@example.com',
            'tinggi_badan' => 130,
            'berat_badan' => 30,
            'anak_ke' => 1,
            'jumlah_saudara' => 1,
            'surat_pindah' => UploadedFile::fake()->create('surat_pindah.pdf', 100),
            'surat_keluar_dapodik' => UploadedFile::fake()->create('dapodik.pdf', 100),
            'printout_nisn' => UploadedFile::fake()->create('nisn.pdf', 100),
            'raport' => UploadedFile::fake()->create('raport.pdf', 100),
            'akta_lahir' => UploadedFile::fake()->create('akta.pdf', 100),
            'kartu_keluarga' => UploadedFile::fake()->create('kk.pdf', 100),
            'declaration' => '1',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('pindahan_pendaftar', [
            'nama' => 'Budi Santoso',
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'III',
            'nisn_sekolah_asal' => '0123456789',
            'status' => 'pending',
        ]);

        $pendaftar = PindahanPendaftar::first();
        $this->assertStringStartsWith('PIND-2026/2027-', $pendaftar->no_pendaftaran);
    }

    public function test_admin_can_accept_pindahan_and_confirm_daftar_ulang_with_dynamic_nis(): void
    {
        Mail::fake();

        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'status' => 'aktif',
        ]);

        PindahanSetting::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => 'ganjil',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'kuota' => 10,
            'status' => 'dibuka',
        ]);

        $admin = $this->createAssignedTeacher(
            'ppdb',
            array_keys(config('assignment_menus.types.ppdb.menus'))
        );

        $pendaftar = PindahanPendaftar::create([
            'no_pendaftaran' => 'PIND-2026/2027-001',
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => 'pending',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'IV',
            'nama' => 'Siti Rahma',
            'jenis_kelamin' => 'P',
            'nomor_kk' => '6543210987654321',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2016-04-12',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => '1234567890123457',
            'alamat' => 'Jl. Merdeka No. 1',
            'desa' => 'Dago',
            'kecamatan' => 'Coblong',
            'kabupaten' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'jenis_pendidikan_asal' => 'SD',
            'nama_sekolah_asal' => 'SDN 02 Jakarta',
            'nisn_sekolah_asal' => '9876543210',
            'nomor_hp' => '081234567891',
            'email' => 'siti@example.com',
            'surat_pindah' => 'pindahan/a.pdf',
            'surat_keluar_dapodik' => 'pindahan/b.pdf',
            'printout_nisn' => 'pindahan/c.pdf',
            'raport' => 'pindahan/d.pdf',
            'akta_lahir' => 'pindahan/e.pdf',
            'kartu_keluarga' => 'pindahan/f.pdf',
        ]);

        $this->actingAs($admin)
            ->post(route('tu.pindahan.pendaftar.terima', $pendaftar))
            ->assertRedirect();

        $pendaftar->refresh();
        $this->assertEquals('diterima', $pendaftar->status);

        $pendaftar->update(['status_daftar_ulang' => 'sudah']);

        $this->actingAs($admin)
            ->post(route('tu.pindahan.daftar-ulang.konfirmasi', $pendaftar))
            ->assertRedirect();

        $pendaftar->refresh();
        $this->assertNotNull($pendaftar->siswa_id);
        $this->assertEquals('2627.4.001', $pendaftar->siswa->nis);
        $this->assertEquals('9876543210', $pendaftar->siswa->nisn);
    }
}
