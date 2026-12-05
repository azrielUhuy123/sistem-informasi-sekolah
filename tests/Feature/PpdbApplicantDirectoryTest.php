<?php

namespace Tests\Feature;

use App\Models\PpdbPendaftar;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpdbApplicantDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_directory_search_and_status_filter_are_server_side(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.applicants']);

        foreach (range(1, 23) as $number) {
            $this->makePendaftar(
                $tahunAjaran,
                $number === 22 ? 'diterima' : 'pending',
                sprintf('Pendaftar %02d', $number)
            );
        }

        $this->actingAs($operator)
            ->get(route('ppdb.pendaftar.index'))
            ->assertOk()
            ->assertViewIs('ppdb.pendaftar.index')
            ->assertViewHas('data', fn ($data) => $data->total() === 23 && $data->count() === 20)
            ->assertSee('page=2', false)
            ->assertSee('dt-ppdb-navigation', false)
            ->assertSee('data-dt-filter-dropdown', false)
            ->assertSee('Status Pendaftar')
            ->assertDontSee('ppdb-status-filter')
            ->assertSee('aria-current="page"', false);

        $this->get(route('ppdb.pendaftar.index', [
            'search' => 'Pendaftar 22',
            'status' => 'diterima',
        ]))
            ->assertOk()
            ->assertSee('Pendaftar 22')
            ->assertDontSee('Pendaftar 01')
            ->assertViewHas('data', fn ($data) => $data->total() === 1);

        $this->get(route('ppdb.pendaftar.index', [
            'status' => ['pending', 'diterima'],
        ]))
            ->assertOk()
            ->assertViewHas('data', fn ($data) => $data->total() === 23)
        ->assertSee('name="status[]"', false)
        ->assertSee('value="pending"', false)
        ->assertSee('value="diterima"', false);
    }

    public function test_verification_queue_only_contains_unresolved_applicants(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.verification']);
        $this->makePendaftar($tahunAjaran, 'pending', 'Pending Applicant');
        $this->makePendaftar($tahunAjaran, 'verifikasi', 'Verification Applicant');
        $this->makePendaftar($tahunAjaran, 'diterima', 'Accepted Applicant');
        $this->makePendaftar($tahunAjaran, 'ditolak', 'Rejected Applicant');

        $this->actingAs($operator)
            ->get(route('ppdb.verifikasi.index'))
            ->assertOk()
            ->assertViewIs('ppdb.pendaftar.index')
            ->assertViewHas('mode', 'verification')
            ->assertViewHas('data', fn ($data) => $data->total() === 2)
            ->assertSee('Pending Applicant')
            ->assertSee('Verification Applicant')
            ->assertDontSee('Accepted Applicant')
            ->assertDontSee('Rejected Applicant')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Semua Pendaftar');
    }

    public function test_rejected_route_uses_shared_listing_without_broadening_menu_access(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.rejected']);
        $this->makePendaftar($tahunAjaran, 'ditolak', 'Rejected Applicant');
        $this->makePendaftar($tahunAjaran, 'pending', 'Pending Applicant');

        $this->actingAs($operator)
            ->get(route('ppdb.ditolak.index'))
            ->assertOk()
            ->assertViewIs('ppdb.pendaftar.index')
            ->assertViewHas('mode', 'rejected')
            ->assertViewHas('data', fn ($data) => $data->total() === 1)
            ->assertSee('Rejected Applicant')
            ->assertDontSee('Pending Applicant')
            ->assertSee('Ditolak')
            ->assertDontSee('Semua Pendaftar');

        $this->get(route('ppdb.pendaftar.index'))->assertForbidden();
    }

    public function test_accepted_listing_shows_active_year_export_and_resend_actions(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.accepted']);
        $this->makePendaftar($tahunAjaran, 'diterima', 'Accepted Applicant');

        $this->actingAs($operator)
            ->get(route('ppdb.diterima.index', ['search' => 'Accepted']))
            ->assertOk()
            ->assertViewIs('ppdb.pendaftar.index')
            ->assertViewHas('mode', 'accepted')
            ->assertSee('Accepted Applicant')
            ->assertSee('Tahun Ajaran 2026/2027')
            ->assertDontSee('ppdb-year-filter')
            ->assertSee(route('ppdb.diterima.export', ['search' => 'Accepted']), false)
            ->assertSee('Export Excel')
            ->assertSee(route('ppdb.diterima.resend-email', PpdbPendaftar::first()), false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Semua Pendaftar');
    }

    public function test_accepted_empty_state_mentions_the_active_year(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $operator = $this->createAssignedTeacher('ppdb', ['operator.ppdb.accepted']);

        $this->actingAs($operator)
            ->get(route('ppdb.diterima.index'))
            ->assertOk()
            ->assertSee('Tahun Ajaran 2026/2027')
            ->assertSee('Belum ada pendaftar yang diterima untuk tahun ajaran aktif.');
    }

    public function test_accepted_listing_is_empty_when_no_academic_year_is_active(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Ganjil',
            'status' => 'selesai',
        ]);
        $operator = $this->createKepsekUser();
        $this->makePendaftar($tahunAjaran, 'diterima', 'Historical Applicant');

        $this->withoutMiddleware()
            ->actingAs($operator)
            ->get(route('ppdb.diterima.index'))
            ->assertOk()
            ->assertViewHas('data', fn ($data) => $data->total() === 0)
            ->assertSee('Tahun ajaran aktif belum ditetapkan.')
            ->assertDontSee('Historical Applicant')
            ->assertDontSee('ppdb-year-filter');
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
        string $nama
    ): PpdbPendaftar {
        static $sequence = 0;
        $sequence++;

        return PpdbPendaftar::create([
            'no_pendaftaran' => sprintf('PPDB-DIRECTORY-%03d', $sequence),
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => $status,
            'status_daftar_ulang' => 'belum',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Kota Uji',
            'tanggal_lahir' => '2018-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => sprintf('%016d', 1000000000000000 + $sequence),
            'alamat' => 'Alamat pengujian',
            'desa' => 'Desa Uji',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
            'kartu_keluarga' => 'ppdb/kk.pdf',
            'ktp' => 'ppdb/ktp.pdf',
            'foto' => 'ppdb/foto.jpg',
            'email' => sprintf('ppdb-directory-%03d@example.test', $sequence),
        ]);
    }
}
