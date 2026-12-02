<?php

namespace Tests\Feature;

use App\Exports\DataKepegawaianExport;
use App\Models\DataKepegawaian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class DataKepegawaianExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_uses_the_active_search_and_jabatan_filters(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.employees']);
        $operator->pegawai()->update(['approval_status' => 'approved']);
        $match = DataKepegawaian::create([
            'nama' => 'Export Search Match',
            'nip' => '000123',
            'jabatan' => 'Guru',
            'approval_status' => 'approved',
        ]);
        DataKepegawaian::create([
            'nama' => 'Export Other Position',
            'nip' => '000124',
            'jabatan' => 'Staf',
            'approval_status' => 'approved',
        ]);
        DataKepegawaian::create([
            'nama' => 'Unmatched Teacher',
            'nip' => '999999',
            'jabatan' => 'Guru',
            'approval_status' => 'approved',
        ]);

        Excel::fake();

        $filters = [
            'search' => 'Export',
            'jabatan' => ['Guru'],
        ];

        $this->actingAs($operator)
            ->get(route('operator.datakepegawaian.index', $filters))
            ->assertOk()
            ->assertSee(route('operator.datakepegawaian.export.excel', $filters))
            ->assertSee('Export Excel');

        $this->actingAs($operator)
            ->get(route('operator.datakepegawaian.export.excel', $filters))
            ->assertOk();

        Excel::assertDownloaded('data-kepegawaian.xlsx', function (DataKepegawaianExport $export) use ($match) {
            return $export->collection()->pluck('nama')->all() === [$match->nama];
        });
    }
}
