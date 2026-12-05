<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\NomorSurat;
use App\Models\PengajuanSurat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruSuratIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_list_searches_filters_and_paginates_school_documents(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.documents']);

        for ($number = 1; $number <= 26; $number++) {
            Dokumen::create([
                'nama_surat' => sprintf('Panduan Sekolah %02d', $number),
                'kategori_surat' => 'Panduan',
                'jenis_dokumen' => 'sekolah',
                'file' => sprintf('panduan-%02d.pdf', $number),
                'created_at' => now()->subSeconds($number),
                'updated_at' => now()->subSeconds($number),
            ]);
        }

        Dokumen::create([
            'nama_surat' => 'Laporan Keuangan',
            'kategori_surat' => 'Laporan',
            'jenis_dokumen' => 'sekolah',
            'file' => 'laporan.pdf',
        ]);
        Dokumen::create([
            'nama_surat' => 'Panduan Siswa',
            'kategori_surat' => 'Panduan',
            'jenis_dokumen' => 'siswa',
            'file' => 'panduan-siswa.pdf',
        ]);

        $filters = [
            'search' => 'Panduan Sekolah',
            'kategori' => ['Panduan'],
        ];

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.dokumen.surat', $filters))
            ->assertOk()
            ->assertSee('Panduan Sekolah 01')
            ->assertDontSee('Laporan Keuangan')
            ->assertDontSee('Panduan Siswa')
            ->assertSee('Lihat File')
            ->assertSee('Download')
            ->assertSee('page=2', false)
            ->assertDontSee('Tambah Dokumen')
            ->assertDontSee('Edit')
            ->assertDontSee('btn-confirm')
            ->assertViewHas('dokumen', fn ($dokumen): bool => $dokumen->total() === 26
                && $dokumen->count() === 25
                && $dokumen->perPage() === 25);

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.dokumen.surat', $filters + ['page' => 2]))
            ->assertOk()
            ->assertDontSee('Laporan Keuangan')
            ->assertViewHas('dokumen', fn ($dokumen): bool => $dokumen->total() === 26
                && $dokumen->count() === 1
                && $dokumen->perPage() === 25);
    }

    public function test_teacher_pengajuan_list_filters_and_paginates_only_the_current_users_submissions(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.letters']);
        $otherUser = User::factory()->create();

        for ($number = 1; $number <= 26; $number++) {
            PengajuanSurat::create([
                'user_id' => $teacher->id,
                'nama_surat' => sprintf('Pengajuan Sekolah %02d', $number),
                'kategori_surat' => 'Internal',
                'perihal' => 'Permohonan administrasi sekolah',
                'pengirim' => 'guru',
                'file_surat' => sprintf('pengajuan-%02d.pdf', $number),
                'status' => 'draft',
                'created_at' => now()->subSeconds($number),
                'updated_at' => now()->subSeconds($number),
            ]);
        }

        PengajuanSurat::create([
            'user_id' => $teacher->id,
            'nama_surat' => 'Pengajuan Eksternal',
            'kategori_surat' => 'Eksternal',
            'perihal' => 'Permohonan administrasi eksternal',
            'pengirim' => 'guru',
            'file_surat' => 'pengajuan-eksternal.pdf',
            'status' => 'draft',
        ]);
        PengajuanSurat::create([
            'user_id' => $teacher->id,
            'nama_surat' => 'Pengajuan Disetujui',
            'kategori_surat' => 'Internal',
            'perihal' => 'Permohonan yang sudah disetujui',
            'pengirim' => 'guru',
            'file_surat' => 'pengajuan-disetujui.pdf',
            'status' => 'disetujui',
        ]);
        PengajuanSurat::create([
            'user_id' => $otherUser->id,
            'nama_surat' => 'Pengajuan Milik Pengguna Lain',
            'kategori_surat' => 'Internal',
            'perihal' => 'Data privat',
            'pengirim' => 'guru',
            'file_surat' => 'pengajuan-pengguna-lain.pdf',
            'status' => 'draft',
        ]);

        $filters = [
            'search' => 'Pengajuan Sekolah',
            'kategori' => ['Internal'],
            'status' => ['draft'],
        ];

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.pengajuan-surat.index', $filters))
            ->assertOk()
            ->assertSee('Pengajuan Sekolah 01')
            ->assertDontSee('Pengajuan Sekolah 26')
            ->assertDontSee('Pengajuan Eksternal')
            ->assertDontSee('Pengajuan Disetujui')
            ->assertDontSee('Pengajuan Milik Pengguna Lain')
            ->assertSee('Detail')
            ->assertDontSee('Buat Pengajuan')
            ->assertDontSee('Edit')
            ->assertDontSee('btn-confirm')
            ->assertSee('page=2', false)
            ->assertViewHas('pengajuan', fn ($pengajuan): bool => $pengajuan->total() === 26
                && $pengajuan->count() === 25
                && $pengajuan->perPage() === 25);

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.pengajuan-surat.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Pengajuan Sekolah 26')
            ->assertDontSee('Pengajuan Milik Pengguna Lain');
    }

    public function test_teacher_number_list_searches_and_paginates_only_the_current_users_numbers(): void
    {
        $teacher = $this->createAssignedTeacher('guru', ['guru.letter_numbers']);
        $otherUser = User::factory()->create();

        for ($number = 1; $number <= 26; $number++) {
            NomorSurat::create([
                'user_id' => $teacher->id,
                'pengirim' => 'guru',
                'nomor_surat' => sprintf('421.1/%03d/SDNMkj/XII/2026', $number),
                'status' => 'digunakan',
                'created_at' => now()->subSeconds($number),
                'updated_at' => now()->subSeconds($number),
            ]);
        }

        NomorSurat::create([
            'user_id' => $otherUser->id,
            'pengirim' => 'guru',
            'nomor_surat' => '421.1/999/SDNMkj/XII/2026',
            'status' => 'digunakan',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.nomor-surat.index', ['search' => '421.1']))
            ->assertOk()
            ->assertSee('421.1/001/SDNMkj/XII/2026')
            ->assertDontSee('421.1/026/SDNMkj/XII/2026')
            ->assertDontSee('421.1/999/SDNMkj/XII/2026')
            ->assertDontSee('Generate Nomor')
            ->assertSee('page=2', false)
            ->assertViewHas('nomorSurat', fn ($nomorSurat): bool => $nomorSurat->total() === 26
                && $nomorSurat->count() === 25
                && $nomorSurat->perPage() === 25);

        $this->actingAs($teacher)
            ->withSession(['active_penugasan' => 'guru'])
            ->get(route('guru-bidang.nomor-surat.index', ['search' => '421.1', 'page' => 2]))
            ->assertOk()
            ->assertSee('421.1/026/SDNMkj/XII/2026')
            ->assertDontSee('421.1/999/SDNMkj/XII/2026');
    }
}
