<?php

namespace Tests\Feature;

use App\Models\DataKepegawaian;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_tu_and_superadmin_guru_tables_share_search_and_filter_behavior(): void
    {
        $operator = $this->createAssignedTeacher('operator', ['operator.teachers']);
        $kepsekEmployee = DataKepegawaian::create([
            'nama' => 'Kepala Sekolah Guru Directory',
            'jabatan' => 'Kepala Sekolah',
        ]);
        $kepsek = User::factory()->create([
            'pegawai_id' => $kepsekEmployee->id,
            'role' => 'superadmin',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);
        $tahunAktif = TahunAjaran::current();
        $kelas = Kelas::create(['nama_kelas' => 'IA']);
        $pegawai = DataKepegawaian::create([
            'nama' => 'Guru Wali Filter',
            'nip' => '9000000000001234',
        ]);
        $guruWali = Guru::create(['data_kepegawaian_id' => $pegawai->id]);
        WaliKelas::create([
            'guru_id' => $guruWali->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAktif->id,
        ]);

        $query = [
            'q' => 'Guru Wali Filter',
            'status' => ['Wali Kelas'],
        ];

        $this->actingAs($operator)
            ->get(route('operator.guru.index', $query))
            ->assertOk()
            ->assertSee('Filter')
            ->assertSee('Kolom')
            ->assertSee('Refresh')
            ->assertSee('Status: Wali Kelas')
            ->assertViewHas('gurus', fn ($gurus) =>
                $gurus->total() === 1 && $gurus->first()->is($guruWali)
            );

        $this->actingAs($kepsek)
            ->get(route('kepsek.guru.index', $query))
            ->assertOk()
            ->assertViewHas('gurus', fn ($gurus) =>
                $gurus->total() === 1 && $gurus->first()->is($guruWali)
            );
    }
}
