<?php

namespace Tests\Feature\Tu;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_searches_accounts_and_applies_array_filters_using_shared_table_controls(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.accounts']);
        $matchedByName = $this->createAccount([
            'name' => 'Rani SearchTerm',
            'username' => 'rani-user',
            'role' => 'guru',
            'is_active' => true,
        ]);
        $matchedByUsername = $this->createAccount([
            'name' => 'Another Person',
            'username' => 'searchterm-user',
            'role' => 'guru',
            'is_active' => true,
        ]);
        $wrongRole = $this->createAccount([
            'name' => 'Rani SearchTerm Student',
            'username' => 'student-user',
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $wrongStatus = $this->createAccount([
            'name' => 'Rani SearchTerm Inactive',
            'username' => 'inactive-user',
            'role' => 'guru',
            'is_active' => false,
        ]);

        $response = $this->actingAs($operator)
            ->get(route('operator.akun.index', [
                'q' => 'SearchTerm',
                'role' => ['guru'],
                'status' => ['1'],
            ]))
            ->assertOk()
            ->assertSee('data-dt-global-search', false)
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertSee('Pencarian: SearchTerm')
            ->assertSee('Role: Guru')
            ->assertSee('Status: Aktif')
            ->assertViewHas('data', function ($data) use ($matchedByName, $matchedByUsername) {
                $actualIds = $data->getCollection()->modelKeys();
                $expectedIds = [$matchedByName->id, $matchedByUsername->id];
                sort($actualIds);
                sort($expectedIds);

                return $data->total() === 2 && $actualIds === $expectedIds;
            });

        $response->assertDontSee($wrongRole->username);
        $response->assertDontSee($wrongStatus->username);
    }

    public function test_index_accepts_scalar_filters_and_preserves_them_in_pagination_links(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.accounts']);

        for ($number = 1; $number <= 21; $number++) {
            $this->createAccount([
                'name' => 'Directory Search ' . $number,
                'username' => 'directory-' . $number,
                'role' => 'guru',
                'is_active' => true,
            ]);
        }

        $this->createAccount([
            'name' => 'Directory Search Inactive',
            'username' => 'directory-inactive',
            'role' => 'guru',
            'is_active' => false,
        ]);

        $response = $this->actingAs($operator)
            ->get(route('operator.akun.index', [
                'q' => 'Directory Search',
                'role' => 'guru',
                'status' => '1',
            ]))
            ->assertOk()
            ->assertViewHas('data', fn ($data) => $data->total() === 21 && $data->count() === 20);

        parse_str((string) parse_url($response->viewData('data')->url(2), PHP_URL_QUERY), $query);

        $this->assertSame('Directory Search', $query['q']);
        $this->assertSame('guru', $query['role']);
        $this->assertSame('1', $query['status']);
    }

    private function createAccount(array $attributes): User
    {
        return User::factory()->create(array_merge([
            'approval_status' => 'approved',
            'is_active' => true,
            'must_change_password' => false,
        ], $attributes));
    }
}
