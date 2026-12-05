<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;
use App\Models\PpdbSetting;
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

    public function test_public_information_page_has_separate_buttons_when_both_registrations_are_open(): void
    {
        $tahunAjaran = $this->makeInformationYear();
        $this->makeInformationPpdbSetting($tahunAjaran, 'dibuka');
        $this->makeInformationPindahanSetting($tahunAjaran, 'dibuka');

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('Daftar PPDB')
            ->assertSee('Daftar Siswa Pindahan')
            ->assertSee(route('ppdb.alur'), false)
            ->assertSee(route('ppdb.pindahan.alur'), false);
    }

    public function test_ppdb_and_pindahan_buttons_use_independent_registration_statuses(): void
    {
        $tahunAjaran = $this->makeInformationYear();
        $ppdbSetting = $this->makeInformationPpdbSetting($tahunAjaran, 'ditutup');
        $pindahanSetting = $this->makeInformationPindahanSetting($tahunAjaran, 'dibuka');

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('PPDB Ditutup')
            ->assertSee('Daftar Siswa Pindahan')
            ->assertSee(route('ppdb.pindahan.alur'), false)
            ->assertDontSee(route('ppdb.alur'), false);

        $ppdbSetting->update(['status' => 'dibuka']);
        $pindahanSetting->update(['status' => 'ditutup']);

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('Daftar PPDB')
            ->assertSee(route('ppdb.alur'), false)
            ->assertSee('Pendaftaran Pindahan Ditutup')
            ->assertDontSee(route('ppdb.pindahan.alur'), false);
    }

    public function test_legacy_pindahan_information_url_redirects_to_the_ppdb_information_page(): void
    {
        $this->get(route('ppdb.pindahan.informasi'))
            ->assertRedirect(route('ppdb.informasi'));
    }

    public function test_public_pindahan_flow_uses_the_shared_wizard_and_its_own_form_route(): void
    {
        $this->get(route('ppdb.pindahan.alur'))
            ->assertOk()
            ->assertSee('data-ppdb-wizard', false)
            ->assertSee('data-ppdb-wizard-step="4"', false)
            ->assertSee('Siapkan Dokumen Persyaratan')
            ->assertSee('Print Out Surat Keluar Dapodik')
            ->assertSee('data-flow-confirmation', false)
            ->assertSee(route('ppdb.pindahan.create'), false)
            ->assertDontSee('assets/images/alur/', false)
            ->assertDontSee(route('ppdb.create'), false);
    }

    public function test_public_ppdb_flow_keeps_its_own_form_route_with_the_shared_wizard(): void
    {
        $this->get(route('ppdb.alur'))
            ->assertOk()
            ->assertSee('data-ppdb-wizard', false)
            ->assertSee('data-flow-confirmation', false)
            ->assertSee(route('ppdb.create'), false)
            ->assertDontSee(route('ppdb.pindahan.create'), false);
    }

    public function test_public_information_shows_active_year_and_pindahan_details_without_ppdb_settings(): void
    {
        $tahunAjaran = $this->makeInformationYear();
        $this->makeInformationPindahanSetting($tahunAjaran, 'dibuka');

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('Tahun Ajaran')
            ->assertSee('2098/2099')
            ->assertSee('Penerimaan Murid Baru (PPDB)')
            ->assertSee('Penerimaan Murid Pindahan')
            ->assertSee('Belum diatur')
            ->assertSee('10 murid')
            ->assertSee('01/01/2098')
            ->assertSee('30/06/2098')
            ->assertSee('Alur Pendaftaran');
    }

    public function test_public_information_uses_explicit_fallbacks_when_program_settings_are_missing(): void
    {
        $this->makeInformationYear();

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('PPDB')
            ->assertSee('Penerimaan Murid Pindahan')
            ->assertSee('Belum diatur')
            ->assertSee('Belum ditentukan')
            ->assertSee('PPDB Belum Diatur')
            ->assertSee('Pindahan Belum Diatur');
    }

    public function test_public_navbar_has_status_and_reenrollment_links_for_both_programs(): void
    {
        $this->makeInformationYear();

        $this->get(route('ppdb.informasi'))
            ->assertOk()
            ->assertSee('publicStatusDropdown')
            ->assertSee('publicReenrollmentDropdown')
            ->assertSee(route('ppdb.status'), false)
            ->assertSee(route('ppdb.pindahan.status'), false)
            ->assertSee(route('ppdb.daftar-ulang'), false)
            ->assertSee(route('ppdb.pindahan.daftar-ulang'), false);
    }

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

        $formResponse = $this->get(route('ppdb.pindahan.create'));
        $formResponse->assertOk()
            ->assertSee('wizard-steps')
            ->assertSee('data-wizard-step="7"', false)
            ->assertSee('id="validationSummary"', false)
            ->assertSee('data-fix-step', false)
            ->assertSee('name="nisn_sekolah_asal"', false)
            ->assertDontSee('name="jenis_registrasi"', false)
            ->assertDontSee('Siswa Baru')
            ->assertDontSee('name="printout_nisn"', false)
            ->assertDontSee('Taman Kanak-Kanak');
        $formContent = $formResponse->getContent();
        $this->assertSame(1, substr_count($formContent, 'name="nisn_sekolah_asal"'));
        $this->assertSame(1, substr_count($formContent, 'name="tingkat_tujuan"'));
        $this->assertSame(1, substr_count($formContent, 'name="jenis_pendidikan_asal"'));
        foreach (range(1, 7) as $step) {
            $this->assertSame(1, substr_count($formContent, 'id="step' . $step . '"'));
        }

        $step1Start = strpos($formContent, '<div id="step1"');
        $step2Start = strpos($formContent, '<div id="step2"');
        $step3Start = strpos($formContent, '<div id="step3"');
        $step4Start = strpos($formContent, '<div id="step4"');
        $step5Start = strpos($formContent, '<div id="step5"');
        $step6Start = strpos($formContent, '<div id="step6"');
        $step7Start = strpos($formContent, '<div id="step7"');
        $this->assertNotFalse($step1Start);
        $this->assertNotFalse($step2Start);
        $this->assertNotFalse($step3Start);
        $this->assertNotFalse($step4Start);
        $this->assertNotFalse($step5Start);
        $this->assertNotFalse($step6Start);
        $this->assertNotFalse($step7Start);

        $step1Content = substr($formContent, $step1Start, $step2Start - $step1Start);
        $step2Content = substr($formContent, $step2Start, $step3Start - $step2Start);
        $step3Content = substr($formContent, $step3Start, $step4Start - $step3Start);
        $step4Content = substr($formContent, $step4Start, $step5Start - $step4Start);
        $step5Content = substr($formContent, $step5Start, $step6Start - $step5Start);
        $step6Content = substr($formContent, $step6Start, $step7Start - $step6Start);
        $step7Content = substr($formContent, $step7Start);
        $this->assertStringContainsString('name="nama"', $step1Content);
        $this->assertStringNotContainsString('name="jenis_registrasi"', $step1Content);
        $this->assertStringNotContainsString('name="tingkat_tujuan"', $step1Content);
        $this->assertStringContainsString('name="provinsi"', $step2Content);
        $this->assertStringContainsString('name="nama_ayah"', $step3Content);
        $this->assertStringContainsString('name="nama_ibu"', $step4Content);
        $this->assertStringContainsString('name="email"', $step5Content);
        $this->assertStringContainsString('name="anak_ke"', $step6Content);
        $this->assertStringContainsString('name="tinggi_badan"', $step6Content);
        $this->assertStringNotContainsString('name="jenis_pendidikan_asal"', $step6Content);
        $this->assertStringNotContainsString('name="tingkat_tujuan"', $step6Content);
        $this->assertStringContainsString('name="tingkat_tujuan"', $step7Content);
        $this->assertStringContainsString('name="jenis_pendidikan_asal"', $step7Content);
        $this->assertStringContainsString('name="surat_pindah"', $step7Content);

        $this->from(route('ppdb.pindahan.create'))
            ->post(route('ppdb.pindahan.store'), [])
            ->assertRedirect(route('ppdb.pindahan.create'))
            ->assertSessionHasErrors(['nik', 'nisn_sekolah_asal', 'surat_pindah']);

        $this->get(route('ppdb.pindahan.create'))
            ->assertOk()
            ->assertSee('NIK wajib diisi.', false)
            ->assertSee('Surat pindah dari sekolah wajib diunggah.', false);

        $response = $this->post(route('ppdb.pindahan.store'), [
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
            'printout_nisn' => null,
            'status' => 'pending',
        ]);

        $pendaftar = PindahanPendaftar::first();
        $this->assertStringStartsWith('PIND-2026/2027-', $pendaftar->no_pendaftaran);
    }

    public function test_admin_can_accept_complete_daftar_ulang_and_place_pindahan_student(): void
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
            'raport' => 'pindahan/d.pdf',
            'akta_lahir' => 'pindahan/e.pdf',
            'kartu_keluarga' => 'pindahan/f.pdf',
        ]);

        $this->actingAs($admin)
            ->post(route('ppdb.pindahan.pendaftar.terima', $pendaftar))
            ->assertRedirect();

        $pendaftar->refresh();
        $this->assertEquals('diterima', $pendaftar->status);

        $pendaftar->update(['status_daftar_ulang' => 'sudah']);

        $this->actingAs($admin)
            ->post(route('ppdb.pindahan.daftar-ulang.konfirmasi', $pendaftar))
            ->assertRedirect();

        $pendaftar->refresh();
        $this->assertNotNull($pendaftar->siswa_id);
        $this->assertEquals('2627.4.001', $pendaftar->siswa->nis);
        $this->assertEquals('9876543210', $pendaftar->siswa->nisn);

        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'IV']);
        $kelasGrup = KelasGrup::create([
            'angkatan_id' => $pendaftar->siswa->angkatan_id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $kelas = Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => 'IVA',
        ]);

        $this->actingAs($admin)
            ->followingRedirects()
            ->get(route('ppdb.pindahan.penempatan-kelas.index'))
            ->assertOk()
            ->assertSee($pendaftar->no_pendaftaran)
            ->assertSee('IV-A');

        $this->actingAs($admin)
            ->post(route('ppdb.pindahan.penempatan-kelas.simpan', $pendaftar), [
                'kelas_id' => $kelas->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('penempatan_siswa', [
            'siswa_id' => $pendaftar->siswa_id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal_keluar' => null,
        ]);

        $this->actingAs($admin)
            ->followingRedirects()
            ->get(route('ppdb.pindahan.penempatan-kelas.index'))
            ->assertOk()
            ->assertDontSee($pendaftar->no_pendaftaran);
    }

    private function makeInformationYear(): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun' => '2098/2099',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
    }

    private function makeInformationPpdbSetting(TahunAjaran $tahunAjaran, string $status): PpdbSetting
    {
        return PpdbSetting::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal_mulai' => '2098-01-01',
            'tanggal_selesai' => '2098-06-30',
            'kuota' => 10,
            'status' => $status,
        ]);
    }

    private function makeInformationPindahanSetting(TahunAjaran $tahunAjaran, string $status): PindahanSetting
    {
        return PindahanSetting::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2098-01-01',
            'tanggal_selesai' => '2098-06-30',
            'kuota' => 10,
            'status' => $status,
        ]);
    }
}
