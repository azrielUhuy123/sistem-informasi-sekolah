<?php

namespace Tests\Feature;

use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PindahanApplicantDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_directory_uses_shared_table_and_server_side_search_and_status_filter(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.pindahan_applicants']);
        $this->makePendaftar($tahunAjaran, 'pending', 'Pending Pindahan');
        $this->makePendaftar($tahunAjaran, 'diterima', 'Accepted Pindahan');

        $this->actingAs($operator)
            ->get(route('ppdb.pindahan.pendaftar.index'))
            ->assertOk()
            ->assertViewIs('ppdb.pindahan.admin.pendaftar.index')
            ->assertViewHas('mode', 'all')
            ->assertSee('dt-pindahan-pendaftar-all')
            ->assertSee('data-dt-filter-dropdown', false)
            ->assertSee('Pending Pindahan')
            ->assertSee('Accepted Pindahan');

        $this->get(route('ppdb.pindahan.pendaftar.index', [
            'search' => 'Accepted',
            'status' => ['diterima'],
        ]))
            ->assertOk()
            ->assertSee('Accepted Pindahan')
            ->assertDontSee('Pending Pindahan')
            ->assertViewHas('data', fn ($data) => $data->total() === 1);
    }

    public function test_verification_and_reenrollment_modes_keep_their_own_records_and_filters(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $verificationOperator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.pindahan_verification',
            'operator.ppdb.pindahan_applicants',
        ]);
        $needsVerification = $this->makePendaftar($tahunAjaran, 'pending', 'Needs Verification');
        $this->makePendaftar($tahunAjaran, 'diterima', 'Accepted Student', 'sudah');

        $this->actingAs($verificationOperator)
            ->get(route('ppdb.pindahan.verifikasi.index'))
            ->assertOk()
            ->assertViewHas('mode', 'verification')
            ->assertSee('Needs Verification')
            ->assertDontSee('Accepted Student');

        $this->get(route('ppdb.pindahan.pendaftar.form-verifikasi', $needsVerification))
            ->assertOk()
            ->assertSee('Berkas Persyaratan')
            ->assertSee('TERIMA PENDAFTAR?');

        $reenrollmentOperator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.pindahan_reenrollment']);
        $this->actingAs($reenrollmentOperator)
            ->get(route('ppdb.pindahan.daftar-ulang.index', [
                'search' => 'Accepted Student',
                'status' => ['sudah'],
            ]))
            ->assertOk()
            ->assertSee('Accepted Student')
            ->assertSee('Konfirmasi')
            ->assertViewHas('data', fn ($data) => $data->total() === 1);
    }

    public function test_accepted_listing_uses_active_year_without_dropdown_and_keeps_resend_action(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $tahunLama = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Ganjil',
            'status' => 'selesai',
        ]);
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.pindahan_accepted']);
        $accepted = $this->makePendaftar($tahunAjaran, 'diterima', 'Accepted Pindahan');
        $this->makePendaftar($tahunLama, 'diterima', 'Accepted Pindahan Tahun Lama');

        $this->actingAs($operator)
            ->get(route('ppdb.pindahan.diterima.index', ['tahun_ajaran_id' => $tahunLama->id]))
            ->assertOk()
            ->assertViewIs('ppdb.pindahan.admin.pendaftar.index')
            ->assertViewHas('mode', 'accepted')
            ->assertDontSee('name="tahun_ajaran_id"', false)
            ->assertSee('2026/2027')
            ->assertDontSee('2025/2026')
            ->assertSee(route('ppdb.pindahan.diterima.resend-email', $accepted), false)
            ->assertSee('Kirim Ulang Email')
            ->assertSee('Accepted Pindahan');
    }

    public function test_accepted_listing_is_empty_when_no_academic_year_is_active(): void
    {
        $tahunLama = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Ganjil',
            'status' => 'selesai',
        ]);
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.pindahan_accepted']);
        TahunAjaran::query()->update(['status' => 'selesai']);
        $this->makePendaftar($tahunLama, 'diterima', 'Historical Accepted Pindahan');

        $this->withoutMiddleware()
            ->actingAs($operator)
            ->get(route('ppdb.pindahan.diterima.index'))
            ->assertOk()
            ->assertViewHas('data', fn ($data) => $data->total() === 0)
            ->assertSee('Tahun ajaran aktif belum ditetapkan.')
            ->assertDontSee('Historical Accepted Pindahan')
            ->assertDontSee('name="tahun_ajaran_id"', false);
    }

    public function test_dashboard_and_settings_render_with_the_shared_page_layout(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        PindahanSetting::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'kuota' => 10,
            'status' => 'dibuka',
        ]);
        $operator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.pindahan_dashboard',
            'operator.ppdb.pindahan_settings',
        ]);

        $this->actingAs($operator)
            ->get(route('ppdb.pindahan.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Siswa Pindahan')
            ->assertSee('Periode Pendaftaran');

        $this->get(route('ppdb.pindahan.pengaturan.index'))
            ->assertOk()
            ->assertSee('Jadwal dan Kuota Penerimaan')
            ->assertSee('name="tahun_ajaran_id"', false)
            ->assertSee('Simpan Pengaturan');
    }

    private function makeTahunAjaran(): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
    }

    private function makePendaftar(
        TahunAjaran $tahunAjaran,
        string $status,
        string $nama,
        string $statusDaftarUlang = 'belum'
    ): PindahanPendaftar {
        static $sequence = 0;
        $sequence++;

        return PindahanPendaftar::create([
            'no_pendaftaran' => sprintf('PIND-DIRECTORY-%03d', $sequence),
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => $status,
            'status_daftar_ulang' => $statusDaftarUlang,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'IV',
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Kota Uji',
            'tanggal_lahir' => '2016-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => sprintf('%016d', 1000000000000000 + $sequence),
            'alamat' => 'Alamat pengujian',
            'desa' => 'Desa Uji',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
            'jenis_pendidikan_asal' => 'SD',
            'nama_sekolah_asal' => 'SDN Uji',
            'nisn_sekolah_asal' => sprintf('%010d', $sequence),
            'nomor_hp' => '081234567890',
            'email' => sprintf('pindahan-directory-%03d@example.test', $sequence),
        ]);
    }
}
