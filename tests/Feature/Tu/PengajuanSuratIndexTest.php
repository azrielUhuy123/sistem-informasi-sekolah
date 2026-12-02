<?php

namespace Tests\Feature\Tu;

use App\Exports\PengajuanSuratAgendaExport;
use App\Models\PengajuanSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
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
            ->get(route('operator.pengajuan-surat.index', $filters))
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
            ->get(route('operator.pengajuan-surat.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('Pengajuan Sekolah 26')
            ->assertDontSee('Pengajuan Eksternal')
            ->assertDontSee('Pengajuan Disetujui');
    }

    public function test_agenda_export_uses_active_search_category_and_status_filters(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.documents']);
        $match = PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Agenda Surat Cocok',
            'kategori_surat' => 'Internal',
            'perihal' => 'Keperluan administrasi',
            'tujuan_surat' => 'Dinas Pendidikan',
            'pengirim' => 'tu',
            'file_surat' => 'agenda-cocok.pdf',
            'status' => 'disetujui',
            'validated_by' => $operator->id,
            'validated_at' => now(),
        ]);
        PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Agenda Surat Cocok Draft',
            'kategori_surat' => 'Internal',
            'perihal' => 'Draf',
            'pengirim' => 'tu',
            'file_surat' => 'agenda-draft.pdf',
            'status' => 'draft',
        ]);
        PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Agenda Surat Cocok Eksternal',
            'kategori_surat' => 'Eksternal',
            'perihal' => 'Eksternal',
            'pengirim' => 'tu',
            'file_surat' => 'agenda-eksternal.pdf',
            'status' => 'disetujui',
        ]);
        PengajuanSurat::create([
            'user_id' => $operator->id,
            'nama_surat' => 'Surat Tidak Cocok',
            'kategori_surat' => 'Internal',
            'perihal' => 'Lainnya',
            'pengirim' => 'tu',
            'file_surat' => 'agenda-lain.pdf',
            'status' => 'disetujui',
        ]);

        Excel::fake();

        $filters = [
            'search' => 'Agenda Surat Cocok',
            'kategori' => ['Internal'],
            'status' => ['disetujui'],
        ];
        $exportUrl = route('operator.pengajuan-surat.export', $filters);

        $this->actingAs($operator)
            ->get(route('operator.pengajuan-surat.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee(e($exportUrl), false);

        $this->actingAs($operator)
            ->get(route('operator.pengajuan-surat.export', $filters + ['page' => 2]))
            ->assertOk();

        Excel::assertDownloaded(
            'buku-agenda-surat.xlsx',
            function (PengajuanSuratAgendaExport $export) use ($match): bool {
                $rows = $export->collection();

                return $rows->count() === 1
                    && $rows->first()->is($match)
                    && $export->map($rows->first())[8] === 'Valid';
            }
        );
    }
}
