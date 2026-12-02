<?php

namespace Tests\Feature;

use App\Http\Controllers\Tu\MataPelajaranController;
use App\Models\MataPelajaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TuMataPelajaranDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_searches_groups_and_paginates_subjects(): void
    {
        for ($number = 1; $number <= 21; $number++) {
            MataPelajaran::create([
                'nama_mapel' => 'Mata Pelajaran ' . $number,
                'kode_mapel' => 'MP-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ]);
        }

        MataPelajaran::create([
            'nama_mapel' => 'Mata Pelajaran 1',
            'kode_mapel' => 'MP-01',
        ]);

        $request = Request::create('/operator/mapel', 'GET', ['q' => 'Mata Pelajaran']);
        $view = app(MataPelajaranController::class)->index($request);
        $mataPelajaran = $view->getData()['mata_pelajaran'];

        $this->assertSame(21, $mataPelajaran->total());
        $this->assertCount(20, $mataPelajaran);
        $this->assertSame(2, $mataPelajaran->first()->count_fase);

        parse_str((string) parse_url($mataPelajaran->url(2), PHP_URL_QUERY), $paginationQuery);
        $this->assertSame('Mata Pelajaran', $paginationQuery['q']);
    }
}
