<?php

namespace Tests\Feature\Tu;

use App\Models\PengajuanSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanSuratIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengajuan_surat_list_uses_server_side_search_filters_and_pagination(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.documents']);

        for ($number = 1; $number <= 26; $number++) {
            PengajuanSurat::create([
                'user_id' => $operator->id,
                'nama_surat' => sprintf('Pengajuan Sekolah %02d', $number),
                'kategori_surat' => 'Internal',
                'perihal' => 'Permohonan administrasi sekolah',
                'pengirim' => 'tu',
                'file_surat' => sprintf('pengajuan-%02d.pdf', $number),
                'status' => 'draft',
                'created_at' => now()->addSeconds($number),
                'updated_at' => now()->addSeconds($number),
            ]);
        }

        PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Pengajuan Eksternal',
            'kategori_surat' => 'Eksternal',
            'perihal' => 'Permohonan administrasi eksternal',
            'pengirim' => 'tu',
            'file_surat' => 'pengajuan-eksternal.pdf',
            'status' => 'draft',
        ]);
        PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Pengajuan Disetujui',
            'kategori_surat' => 'Internal',
            'perihal' => 'Permohonan yang sudah disetujui',
            'pengirim' => 'tu',
            'file_surat' => 'pengajuan-disetujui.pdf',
            'status' => 'disetujui',
        ]);

        $filters = [
            'search' => 'Pengajuan',
            'kategori' => ['Internal'],
            'status' => ['draft'],
        ];

        $this->actingAs($operator)
            ->get(route('tu.pengajuan-surat.index', $filters))
            ->assertOk()
            ->assertSee('Pengajuan Sekolah 01')
            ->assertDontSee('Pengajuan Sekolah 26')
            ->assertDontSee('Pengajuan Eksternal')
            ->assertDontSee('Pengajuan Disetujui')
            ->assertSee('dt-filter-chips', false)
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertSee('Tambah Dokumen')
            ->assertSee('page=2', false);

        $this->actingAs($operator)
            ->get(route('tu.pengajuan-surat.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Pengajuan Sekolah 26')
            ->assertDontSee('Pengajuan Eksternal')
            ->assertDontSee('Pengajuan Disetujui');
    }
}
