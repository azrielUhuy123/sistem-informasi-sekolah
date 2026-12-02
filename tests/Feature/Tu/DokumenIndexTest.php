<?php

namespace Tests\Feature\Tu;

use App\Models\Dokumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DokumenIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_documents_use_server_side_search_filter_and_pagination(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.documents']);

        for ($number = 1; $number <= 26; $number++) {
            Dokumen::create([
                'nama_surat' => sprintf('Dokumen Sekolah %02d', $number),
                'kategori_surat' => 'Internal',
                'jenis_dokumen' => 'sekolah',
                'file' => sprintf('sekolah-%02d.pdf', $number),
            ]);
        }

        Dokumen::create([
            'nama_surat' => 'Dokumen Sekolah Eksternal',
            'kategori_surat' => 'Eksternal',
            'jenis_dokumen' => 'sekolah',
            'file' => 'sekolah-eksternal.pdf',
        ]);
        Dokumen::create([
            'nama_surat' => 'Dokumen Siswa 01',
            'kategori_surat' => 'Internal',
            'jenis_dokumen' => 'siswa',
            'file' => 'siswa-01.pdf',
        ]);

        $filters = [
            'search' => 'Dokumen Sekolah',
            'kategori' => ['Internal'],
        ];

        $this->actingAs($operator)
            ->get(route('operator.dokumen.sekolah', $filters))
            ->assertOk()
            ->assertSee('Dokumen Sekolah 01')
            ->assertSee('Dokumen Sekolah 25')
            ->assertDontSee('Dokumen Sekolah 26')
            ->assertDontSee('Dokumen Sekolah Eksternal')
            ->assertDontSee('Dokumen Siswa 01')
            ->assertSee('dt-filter-chips', false)
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertSee('Tambah Dokumen Sekolah')
            ->assertSee(route('operator.dokumen.siswa'), false)
            ->assertSee('page=2', false);

        $this->actingAs($operator)
            ->get(route('operator.dokumen.sekolah', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Dokumen Sekolah 26')
            ->assertDontSee('Dokumen Sekolah Eksternal');
    }

    public function test_student_documents_have_their_own_list_and_navigation_state(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.documents']);
        Dokumen::create([
            'nama_surat' => 'Surat Siswa Aktif',
            'kategori_surat' => 'Akademik',
            'jenis_dokumen' => 'siswa',
            'file' => 'surat-siswa.pdf',
        ]);
        Dokumen::create([
            'nama_surat' => 'Surat Sekolah Tersembunyi',
            'kategori_surat' => 'Akademik',
            'jenis_dokumen' => 'sekolah',
            'file' => 'surat-sekolah.pdf',
        ]);

        $this->actingAs($operator)
            ->get(route('operator.dokumen.siswa'))
            ->assertOk()
            ->assertSee('Surat Siswa Aktif')
            ->assertDontSee('Surat Sekolah Tersembunyi')
            ->assertSee('Tambah Dokumen Siswa')
            ->assertSee(route('operator.dokumen.sekolah'), false)
            ->assertSee('Dokumen Siswa')
            ->assertDontSee('Dokumen Sekolah</a>', false);
    }
}
