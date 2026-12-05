<?php

namespace Tests\Feature;

use App\Exports\PpdbDiterimaExport;
use App\Exports\RekapPpdbExport;
use App\Models\PpdbPendaftar;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class PpdbDiterimaExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_only_contains_accepted_registrants_from_the_selected_year(): void
    {
        $tahunA = $this->makeTahunAjaran('2026/2027', 'aktif');
        $tahunB = $this->makeTahunAjaran('2027/2028', 'draft');
        $acceptedA = $this->makePendaftar($tahunA, 'diterima', 'sudah');
        $this->makePendaftar($tahunB, 'diterima');
        $this->makePendaftar($tahunA, 'pending');

        $export = new PpdbDiterimaExport($tahunA->id);

        $this->assertSame([$acceptedA->id], $export->collection()->modelKeys());
    }

    public function test_export_has_only_the_ten_approved_headings_and_expected_mapping(): void
    {
        $tahunAjaran = $this->makeTahunAjaran('2026/2027', 'aktif');
        $pendaftar = $this->makePendaftar($tahunAjaran, 'diterima', 'sudah');
        $belumDaftarUlang = $this->makePendaftar($tahunAjaran, 'diterima', 'belum');
        $export = new PpdbDiterimaExport($tahunAjaran->id);

        $this->assertSame([
            'No',
            'No. Pendaftaran',
            'Nama Lengkap',
            'NIK',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Asal Sekolah',
            'Alamat',
            'Status Daftar Ulang',
        ], $export->headings());

        $this->assertSame([
            1,
            $pendaftar->no_pendaftaran,
            $pendaftar->nama,
            "'{$pendaftar->nik}",
            $pendaftar->jenis_kelamin,
            $pendaftar->tempat_lahir,
            '01-01-2018',
            $pendaftar->nama_sekolah_asal,
            $pendaftar->alamat,
            'Sudah Daftar Ulang',
        ], $export->map($pendaftar));

        $this->assertNotContains('NISN', $export->headings());
        $this->assertNotContains('Jalur', $export->headings());
        $this->assertSame(
            'Belum Daftar Ulang',
            (new PpdbDiterimaExport($tahunAjaran->id))->map($belumDaftarUlang)[9]
        );
    }

    public function test_export_endpoint_downloads_for_the_active_year_without_a_year_parameter(): void
    {
        $tahunAjaran = $this->makeTahunAjaran('2026/2027', 'aktif');
        $tahunLain = $this->makeTahunAjaran('2027/2028', 'draft');
        $acceptedMatch = $this->makePendaftar($tahunAjaran, 'diterima');
        $acceptedMatch->update(['nama' => 'Target Applicant']);
        $this->makePendaftar($tahunAjaran, 'diterima');
        $this->makePendaftar($tahunLain, 'diterima');
        Excel::fake();

        $response = $this->actingAs($this->makeTu())
            ->get(route('ppdb.diterima.export', ['search' => 'Target']));

        $response->assertOk();
        Excel::assertDownloaded(
            'data-diterima-2026-2027.xlsx',
            fn (PpdbDiterimaExport $export) => $export->collection()->modelKeys() === [$acceptedMatch->id]
        );
    }

    public function test_export_reports_an_error_when_no_academic_year_is_active(): void
    {
        $this->makeTahunAjaran('2025/2026', 'selesai');

        $this->withoutMiddleware()
            ->actingAs($this->createKepsekUser())
            ->get(route('ppdb.diterima.export'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Tahun ajaran aktif belum ditetapkan.');
    }

    public function test_legacy_excel_report_route_downloads_a_filtered_report(): void
    {
        $tahunAjaran = $this->makeTahunAjaran('2026/2027', 'aktif');
        $pending = $this->makePendaftar($tahunAjaran, 'pending');
        $this->makePendaftar($tahunAjaran, 'diterima');
        Excel::fake();

        $this->actingAs($this->makeTu())
            ->get(route('ppdb.excel', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'status' => 'pending',
            ]))
            ->assertOk();

        Excel::assertDownloaded('rekap-operator.ppdb.xlsx');

        $export = new RekapPpdbExport(
            app(\App\Services\PpdbReportService::class)->export([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'status' => 'pending',
            ])
        );
        $this->assertSame([$pending->id], $export->collection()->modelKeys());
        $this->assertSame([
            'No',
            'No. Pendaftaran',
            'Nama Lengkap',
            'NIK',
            'Jenis Kelamin',
            'Tanggal Pendaftaran',
            'Tahun Ajaran',
            'Status',
        ], $export->headings());
    }

    public function test_legacy_pdf_report_route_downloads_and_validates_filters(): void
    {
        $tahunAjaran = $this->makeTahunAjaran('2026/2027', 'aktif');
        $this->makePendaftar($tahunAjaran, 'diterima');

        $this->actingAs($this->makeTu())
            ->get(route('ppdb.pdf', ['tahun_ajaran_id' => $tahunAjaran->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=rekap-operator.ppdb.pdf');

        $this->actingAs($this->makeTu())
            ->get(route('ppdb.pdf', ['status' => 'unknown']))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
    }

    public function test_accepted_page_only_shows_active_year_without_a_year_dropdown(): void
    {
        $tahunA = $this->makeTahunAjaran('2026/2027', 'aktif');
        $tahunB = $this->makeTahunAjaran('2027/2028', 'draft');
        $acceptedA = $this->makePendaftar($tahunA, 'diterima');
        $this->makePendaftar($tahunB, 'diterima');
        foreach (range(1, 20) as $_) {
            $this->makePendaftar($tahunA, 'diterima');
        }

        $this->actingAs($this->makeTu())
            ->get(route('ppdb.diterima.index'))
            ->assertOk()
            ->assertViewHas('data', function ($data) use ($acceptedA) {
                return $data->total() === 21
                    && $data->getCollection()->contains($acceptedA)
                    && $data->getCollection()->every(
                        fn (PpdbPendaftar $pendaftar) => $pendaftar->tahun_ajaran_id === $acceptedA->tahun_ajaran_id
                    );
            })
            ->assertSee('Tahun Ajaran 2026/2027')
            ->assertDontSee('ppdb-year-filter')
            ->assertSee('page=2', false);
    }

    private function makeTahunAjaran(string $tahun, string $status): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun' => $tahun,
            'semester' => 'Ganjil',
            'status' => $status,
        ]);
    }

    private function makePendaftar(
        TahunAjaran $tahunAjaran,
        string $status,
        string $statusDaftarUlang = 'belum'
    ): PpdbPendaftar {
        return PpdbPendaftar::create([
            'no_pendaftaran' => 'PPDB-EXPORT-' . bin2hex(random_bytes(6)),
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => $status,
            'status_daftar_ulang' => $statusDaftarUlang,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => 'Peserta Export PPDB',
            'jenis_kelamin' => 'L',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2018-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat peserta',
            'desa' => 'Desa',
            'kecamatan' => 'Kecamatan',
            'kabupaten' => 'Kabupaten',
            'provinsi' => 'Provinsi',
            'nama_sekolah_asal' => 'TK Contoh',
        ]);
    }

    private function makeTu(): User
    {
        return $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));
    }
}