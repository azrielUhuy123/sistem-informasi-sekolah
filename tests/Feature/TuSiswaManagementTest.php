<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TuSiswaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->actingAs(User::factory()->create());
    }

    public function test_index_applies_array_filters_and_an_allowlisted_sort(): void
    {
        [$tahunAjaran, $angkatan, $kelasGrup, $kelas] = $this->createPlacementGroup();
        $student = $this->createStudent($kelas, $tahunAjaran, 'Siswa Alfa', '7002001');
        $this->createStudent($kelas, $tahunAjaran, 'Siswa Beta', '7002002');

        $this->get(route('operator.siswa.index', [
            'kelas' => [$kelasGrup->id],
            'rombel' => [$kelas->id],
            'angkatan' => [$angkatan->id],
            'status' => ['aktif'],
            'search' => 'Alfa',
            'sort' => 'nis',
            'order' => 'desc',
        ]))
            ->assertOk()
            ->assertViewHas('siswa', function ($students) use ($student) {
                return $students->total() === 1
                    && $students->first()->is($student);
            })
            ->assertSee('Siswa Alfa')
            ->assertSee('Operator')
            ->assertSee('Kelola Akademik')
            ->assertSee('data-dt-bulk-action-toggle', false)
            ->assertSee('data-dt-bulk-action-option="nonaktifkan"', false)
            ->assertDontSee('Tambah Siswa')
            ->assertDontSee('Impor Data')
            ->assertDontSee('<select name="action"', false)
            ->assertDontSee('aria-sort')
            ->assertDontSee('NIS : 7002001')
            ->assertDontSee('Siswa Beta');
    }

    public function test_index_rejects_unrecognized_sort_parameters(): void
    {
        $this->get(route('operator.siswa.index', ['sort' => 'nama;drop-table']))
            ->assertSessionHasErrors('sort');
    }

    public function test_create_requires_a_selected_rombel_and_passes_it_to_the_form(): void
    {
        [, , , $kelas] = $this->createPlacementGroup();

        $this->withViewErrors([])
            ->get(route('operator.siswa.create', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('name="kelas_id"', false)
            ->assertSee($kelas->nama_kelas_label);
    }

    public function test_bulk_status_actions_update_students_transactionally(): void
    {
        [$tahunAjaran, , , $kelas] = $this->createPlacementGroup();
        $active = $this->createStudent($kelas, $tahunAjaran, 'Siswa Aktif', '7002003');
        $inactive = $this->createStudent($kelas, $tahunAjaran, 'Siswa Nonaktif', '7002004');

        $this->post(route('operator.siswa.bulk'), [
            'ids' => [$active->id, $inactive->id],
            'action' => 'nonaktifkan',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', '2 siswa berhasil dinonaktifkan.');

        $this->assertSoftDeleted('siswa', ['id' => $active->id]);
        $this->assertSoftDeleted('siswa', ['id' => $inactive->id]);

        $this->post(route('operator.siswa.bulk'), [
            'ids' => [$active->id, $inactive->id],
            'action' => 'aktifkan',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', '2 siswa berhasil diaktifkan.');

        $this->assertNotSoftDeleted('siswa', ['id' => $active->id]);
        $this->assertNotSoftDeleted('siswa', ['id' => $inactive->id]);
    }

    public function test_bulk_action_rejects_duplicate_student_ids(): void
    {
        $student = Siswa::create([
            'nama' => 'Siswa Uji',
            'nis' => '7002005',
            'jenis_kelamin' => 'L',
        ]);

        $this->post(route('operator.siswa.bulk'), [
            'ids' => [$student->id, $student->id],
            'action' => 'nonaktifkan',
        ])->assertSessionHasErrors('ids.1');

        $this->assertNotSoftDeleted('siswa', ['id' => $student->id]);
    }

    private function createPlacementGroup(): array
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $angkatan = Angkatan::create(['tahun' => 2026]);
        $kelasMaster = KelasMaster::create(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $kelas = Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => 'IA',
        ]);

        return [$tahunAjaran, $angkatan, $kelasGrup, $kelas];
    }

    private function createStudent(Kelas $kelas, TahunAjaran $tahunAjaran, string $name, string $nis): Siswa
    {
        $student = Siswa::create([
            'nama' => $name,
            'nis' => $nis,
            'jenis_kelamin' => 'L',
        ]);

        PenempatanSiswa::create([
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);

        return $student;
    }
}
