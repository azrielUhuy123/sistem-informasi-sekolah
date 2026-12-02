<?php

namespace Tests\Feature;

use App\Exports\RombelSiswaExport;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class KelasRombelCrudTest extends TestCase
{
    use RefreshDatabase;

    private Angkatan $angkatan;

    private KelasMaster $kelasMaster;

    private KelasGrup $kelasGrup;

    private TahunAjaran $tahunAjaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $this->angkatan = Angkatan::create(['tahun' => 2026]);
        $this->kelasMaster = KelasMaster::create(['tingkat' => 'I']);
        $this->kelasGrup = KelasGrup::create([
            'angkatan_id' => $this->angkatan->id,
            'kelas_master_id' => $this->kelasMaster->id,
        ]);

        $this->actingAs($this->createAssignedTeacher('operator', ['operator.classes']));
    }

    public function test_tu_can_create_a_rombel_inside_a_kelas_grup(): void
    {
        $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
            'expected_name' => 'IA',
        ])
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'IA',
        ]);
    }

    public function test_next_rombel_name_is_generated_automatically(): void
    {
        $this->createRombel($this->kelasGrup, 'IA');

        $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
            'expected_name' => 'IB',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'IB',
        ]);
    }

    public function test_rombel_after_c_requires_confirmation_and_is_shown_in_a_modal(): void
    {
        foreach (['IA', 'IB', 'IC'] as $name) {
            $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
                'expected_name' => $name,
            ])->assertSessionHas('success');
        }

        $this->get(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertOk()
            ->assertSee('Tambah Rombel')
            ->assertSee('I-D')
            ->assertSee('Konfirmasi Rombel Tambahan')
            ->assertSee('Rombel standar untuk tingkat ini adalah A sampai C.');

        $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
            'expected_name' => 'ID',
        ])
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('kelas', [
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'ID',
        ]);

        $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
            'expected_name' => 'ID',
            'confirm_over_limit' => '1',
        ])
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'ID',
        ]);
    }

    public function test_same_rombel_name_is_allowed_in_a_different_group(): void
    {
        $otherGroup = $this->createGroupForYear(2027);

        $this->post(route('operator.kelas.rombel.store', $this->kelasGrup->id), [
            'expected_name' => 'IA',
        ])->assertSessionHas('success');

        $this->post(route('operator.kelas.rombel.store', $otherGroup->id), [
            'expected_name' => 'IA',
        ])->assertSessionHas('success');

        $this->assertSame(1, Kelas::where('kelas_grup_id', $this->kelasGrup->id)->where('nama_kelas', 'IA')->count());
        $this->assertSame(1, Kelas::where('kelas_grup_id', $otherGroup->id)->where('nama_kelas', 'IA')->count());
    }

    public function test_rombel_list_is_scoped_to_its_angkatan_and_kelas_grup(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $otherGroup = $this->createGroupForYear(2027);
        $this->createRombel($otherGroup, 'IA');

        $this->get(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertOk()
            ->assertSee('Angkatan 2026')
            ->assertSee('Kelas I')
            ->assertSee('I-A')
            ->assertViewHas('rombels', fn ($rombels) =>
                $rombels->count() === 1 && $rombels->first()->is($rombel)
            );
    }

    public function test_rombel_student_detail_uses_the_standard_table_without_bulk_selection(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $this->createPlacement($rombel);

        $this->get(route('operator.kelas.rombel.show', $rombel->id))
            ->assertOk()
            ->assertSee('tableSiswaKelas')
            ->assertSee('Daftar Siswa')
            ->assertSee('NIS')
            ->assertSee('Filter')
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertDontSee('Tambah Siswa')
            ->assertDontSee('data-dt-bulk-persist')
            ->assertDontSee('name="ids[]"');
    }

    public function test_rombel_student_detail_filters_by_gender_and_search(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $this->createPlacement($rombel);

        $femaleStudent = Siswa::create([
            'nama' => 'Siswa Perempuan Filter',
            'nis' => 'nis-filter-' . bin2hex(random_bytes(4)),
            'jenis_kelamin' => 'P',
            'angkatan_id' => $this->angkatan->id,
        ]);
        PenempatanSiswa::create([
            'siswa_id' => $femaleStudent->id,
            'kelas_id' => $rombel->id,
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_masuk' => '2026-07-01',
        ]);

        $this->get(route('operator.kelas.rombel.show', $rombel->id) . '?search=Perempuan&gender%5B%5D=P')
            ->assertOk()
            ->assertSee('Jenis Kelamin: Perempuan')
            ->assertViewHas('siswa', fn ($paginator) =>
                $paginator->total() === 1
                && $paginator->getCollection()->first()?->siswa?->is($femaleStudent)
            );
    }

    public function test_rombel_student_export_applies_search_gender_and_active_year_filters(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $match = Siswa::create([
            'nama' => 'Export Perempuan Match',
            'nis' => '00001234',
            'nisn' => '00009876',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2018-01-02',
            'angkatan_id' => $this->angkatan->id,
        ]);
        $otherFemale = Siswa::create([
            'nama' => 'Siswa Perempuan Lain',
            'nis' => '00001235',
            'jenis_kelamin' => 'P',
            'angkatan_id' => $this->angkatan->id,
        ]);
        $male = Siswa::create([
            'nama' => 'Export Laki-laki Match',
            'nis' => '00001236',
            'jenis_kelamin' => 'L',
            'angkatan_id' => $this->angkatan->id,
        ]);
        $historicalStudent = Siswa::create([
            'nama' => 'Export Perempuan Lama',
            'nis' => '00001237',
            'jenis_kelamin' => 'P',
            'angkatan_id' => $this->angkatan->id,
        ]);

        $placeStudent = function (Siswa $student, TahunAjaran $year) use ($rombel): void {
            PenempatanSiswa::create([
                'siswa_id' => $student->id,
                'kelas_id' => $rombel->id,
                'tahun_ajaran_id' => $year->id,
                'tanggal_masuk' => '2026-07-01',
            ]);
        };
        $placeStudent($match, $this->tahunAjaran);
        $placeStudent($otherFemale, $this->tahunAjaran);
        $placeStudent($male, $this->tahunAjaran);

        $previousYear = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Ganjil',
            'status' => 'selesai',
        ]);
        $placeStudent($historicalStudent, $previousYear);

        $filters = [
            'search' => 'Export',
            'gender' => ['P'],
        ];
        $expectedExportUrl = route('operator.kelas.rombel.export', [
            'rombel' => $rombel->id,
        ] + $filters);

        $this->get(route('operator.kelas.rombel.show', [
            'id' => $rombel->id,
            'search' => $filters['search'],
            'gender' => $filters['gender'],
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee(e($expectedExportUrl), false);

        Excel::fake();

        $this->get(route('operator.kelas.rombel.export', [
            'rombel' => $rombel->id,
        ] + $filters + ['page' => 2]))
            ->assertOk();

        Excel::assertDownloaded(
            'DAFTAR SISWA KELAS I-A TAHUN 2026-2027.xlsx',
            function (RombelSiswaExport $export) use ($match): bool {
                $placement = $export->collection()->first();
                $row = $export->map($placement);

                return $export->collection()->count() === 1
                    && $placement->siswa->is($match)
                    && $row[1] === '00001234'
                    && $row[6] === '02/01/2018';
            }
        );
    }

    public function test_legacy_create_url_returns_to_the_automatic_rombel_list(): void
    {
        $this->get(route('operator.kelas.rombel.create', $this->kelasGrup->id))
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id));
    }

    public function test_unused_rombel_can_be_renamed(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');

        $this->put(route('operator.kelas.rombel.update', $rombel->id), [
            'nama_kelas' => 'I-B',
        ])
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'id' => $rombel->id,
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'IB',
        ]);
    }

    public function test_rombel_cannot_be_moved_to_another_kelas_grup(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $otherGroup = $this->createGroupForYear(2027);

        $this->put(route('operator.kelas.rombel.update', $rombel->id), [
            'nama_kelas' => 'I-B',
            'kelas_grup_id' => $otherGroup->id,
        ])->assertSessionHasErrors('kelas_grup_id');

        $this->assertDatabaseHas('kelas', [
            'id' => $rombel->id,
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'IA',
        ]);
    }

    public function test_unused_rombel_can_be_deleted(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');

        $this->delete(route('operator.kelas.rombel.destroy', $rombel->id))
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('kelas', ['id' => $rombel->id]);
    }

    public function test_rombel_with_placement_cannot_be_deleted(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $this->createPlacement($rombel);

        $this->delete(route('operator.kelas.rombel.destroy', $rombel->id))
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kelas', [
            'id' => $rombel->id,
            'deleted_at' => null,
        ]);
        $this->assertSame(1, PenempatanSiswa::where('kelas_id', $rombel->id)->count());
    }

    public function test_rombel_with_only_historical_placement_can_be_deleted(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $placement = $this->createPlacement($rombel);
        $placement->update(['tanggal_keluar' => '2026-10-01']);

        $this->delete(route('operator.kelas.rombel.destroy', $rombel->id))
            ->assertRedirect(route('operator.kelas.rombel.index', $this->kelasGrup->id))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('kelas', ['id' => $rombel->id]);
    }

    public function test_rombel_with_placement_cannot_be_renamed(): void
    {
        $rombel = $this->createRombel($this->kelasGrup, 'IA');
        $this->createPlacement($rombel);

        $this->put(route('operator.kelas.rombel.update', $rombel->id), [
            'nama_kelas' => 'I-B',
        ])->assertSessionHasErrors('nama_kelas');

        $this->assertDatabaseHas('kelas', [
            'id' => $rombel->id,
            'kelas_grup_id' => $this->kelasGrup->id,
            'nama_kelas' => 'IA',
        ]);
    }

    private function createRombel(KelasGrup $kelasGrup, string $namaKelas): Kelas
    {
        return Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => $namaKelas,
        ]);
    }

    private function createGroupForYear(int $year): KelasGrup
    {
        $angkatan = Angkatan::create(['tahun' => $year]);

        return KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $this->kelasMaster->id,
        ]);
    }

    private function createPlacement(Kelas $rombel): PenempatanSiswa
    {
        $siswa = Siswa::create([
            'nama' => 'Siswa Uji Rombel',
            'nis' => 'nis-' . bin2hex(random_bytes(4)),
            'jenis_kelamin' => 'L',
            'angkatan_id' => $this->angkatan->id,
        ]);

        return PenempatanSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $rombel->id,
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_masuk' => '2026-07-01',
        ]);
    }
}