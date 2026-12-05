<?php

namespace Tests\Feature;

use App\Models\PpdbPendaftar;
use App\Models\TahunAjaran;
use Database\Seeders\PpdbDummyDaftarUlangMenungguKonfirmasiSeeder;
use Database\Seeders\PpdbDummyPendaftarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpdbDummyPendaftarSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_fictional_rejected_and_verification_applicants_idempotently(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);

        $this->seed(PpdbDummyPendaftarSeeder::class);
        $this->seed(PpdbDummyPendaftarSeeder::class);

        $applicants = PpdbPendaftar::query()
            ->where('no_pendaftaran', 'like', 'PPDB-DUMMY-%')
            ->get();

        $this->assertCount(20, $applicants);
        $this->assertSame(10, $applicants->where('status', 'ditolak')->count());
        $this->assertSame(10, $applicants->where('status', 'verifikasi')->count());
        $this->assertSame(
            [$tahunAjaran->id],
            $applicants->pluck('tahun_ajaran_id')->unique()->values()->all()
        );
        $this->assertSame(20, $applicants->pluck('nama')->unique()->count());
        $this->assertTrue(
            $applicants->every(fn (PpdbPendaftar $applicant) => str_starts_with($applicant->email, 'ppdb-dummy-'))
        );
    }

    public function test_it_seeds_a_fictional_completed_registration_waiting_for_committee_confirmation(): void
    {
        TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);

        $this->seed(PpdbDummyDaftarUlangMenungguKonfirmasiSeeder::class);
        $this->seed(PpdbDummyDaftarUlangMenungguKonfirmasiSeeder::class);

        $applicant = PpdbPendaftar::query()
            ->where('no_pendaftaran', 'like', 'PPDB-DUMMY-UL-%')
            ->firstOrFail();

        $this->assertSame('Nara Sekar Wulandari', $applicant->nama);
        $this->assertSame('diterima', $applicant->status);
        $this->assertSame('sudah', $applicant->status_daftar_ulang);
        $this->assertNull($applicant->siswa_id);
        $this->assertSame(
            1,
            PpdbPendaftar::query()->where('no_pendaftaran', 'like', 'PPDB-DUMMY-UL-%')->count()
        );
    }
}
