<?php

namespace Tests\Feature;

use App\Http\Controllers\Tu\EkskulController;
use App\Models\DataKepegawaian;
use App\Models\Ekskul;
use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TuEkskulDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_searches_activity_description_and_teacher_and_paginates(): void
    {
        for ($number = 1; $number <= 21; $number++) {
            Ekskul::create([
                'nama' => 'Ekskul ' . $number,
                'deskripsi' => 'Kegiatan sekolah',
            ]);
        }

        $teacher = Guru::create([
            'data_kepegawaian_id' => DataKepegawaian::create([
                'nama' => 'Pembina Basket',
            ])->id,
        ]);
        Ekskul::create([
            'nama' => 'Basket',
            'deskripsi' => 'Kegiatan olahraga',
            'guru_id' => $teacher->id,
        ]);

        $controller = app(EkskulController::class);
        $request = Request::create('/operator/ekskul', 'GET', ['q' => 'Ekskul']);
        $this->app->instance('request', $request);
        $paginatedView = $controller->index($request);
        $ekskuls = $paginatedView->getData()['ekskuls'];

        $this->assertSame(21, $ekskuls->total());
        $this->assertCount(20, $ekskuls);
        parse_str((string) parse_url($ekskuls->url(2), PHP_URL_QUERY), $paginationQuery);
        $this->assertSame('Ekskul', $paginationQuery['q']);

        $teacherRequest = Request::create('/operator/ekskul', 'GET', ['q' => 'Pembina Basket']);
        $this->app->instance('request', $teacherRequest);
        $teacherSearchView = $controller->index($teacherRequest);

        $this->assertSame(1, $teacherSearchView->getData()['ekskuls']->total());
    }
}
