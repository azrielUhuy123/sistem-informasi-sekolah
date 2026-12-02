<?php

namespace Tests\Feature\Tu;

use App\Models\NomorSurat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomorSuratIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_searches_and_paginates_only_the_current_users_letters(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.documents']);
        $otherUser = User::factory()->create();

        for ($number = 1; $number <= 26; $number++) {
            NomorSurat::create([
                'user_id' => $operator->id,
                'pengirim' => 'tu',
                'nomor_surat' => sprintf('421.1/%03d/SDNMkj/XII/2026', $number),
                'status' => 'digunakan',
                'created_at' => now()->addSeconds($number),
                'updated_at' => now()->addSeconds($number),
            ]);
        }

        NomorSurat::create([
            'user_id' => $otherUser->id,
            'pengirim' => 'tu',
            'nomor_surat' => '421.1/999/SDNMkj/XII/2026',
            'status' => 'digunakan',
        ]);

        $response = $this->actingAs($operator)
            ->get(route('operator.nomor-surat.index', ['search' => '421.1']))
            ->assertOk()
            ->assertSee('dt-tu-nomor-surat')
            ->assertSee('data-dt-global-search', false)
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertSee('Generate Nomor')
            ->assertSee('Search: 421.1')
            ->assertSee('421.1/026/SDNMkj/XII/2026')
            ->assertDontSee('421.1/001/SDNMkj/XII/2026')
            ->assertDontSee('421.1/999/SDNMkj/XII/2026')
            ->assertSee('page=2', false)
            ->assertViewHas('nomorSurat', fn ($letters) => $letters->total() === 26 && $letters->count() === 25);

        $this->assertLessThan(
            strpos($response->getContent(), 'Generate Nomor'),
            strpos($response->getContent(), '>Refresh</a>')
        );

        parse_str((string) parse_url($response->viewData('nomorSurat')->url(2), PHP_URL_QUERY), $query);
        $this->assertSame('421.1', $query['search']);

        $this->actingAs($operator)
            ->get(route('operator.nomor-surat.index', ['search' => '421.1', 'page' => 2]))
            ->assertOk()
            ->assertSee('421.1/001/SDNMkj/XII/2026')
            ->assertDontSee('421.1/999/SDNMkj/XII/2026');
    }
}
