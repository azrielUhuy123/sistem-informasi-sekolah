<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\Guru;
use App\Models\HariSekolah;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\MataPelajaran;
use App\Models\PengajuanJadwal;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruStatusValidasiDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_status_page_uses_operator_table_and_search_and_status_filters(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $teacher = $this->createAssignedTeacher('guru', ['guru.schedule_status']);
        $guruId = Guru::where('data_kepegawaian_id', $teacher->pegawai_id)->value('id');
        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'IV']);
        $angkatan = Angkatan::create(['tahun' => 2022]);
        $kelasGrup = KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $kelas = Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => 'IV-A',
        ]);
        $hari = HariSekolah::create(['nama' => 'Senin', 'urutan' => 1]);
        $jam = JamPelajaran::create([
            'jam_ke' => 1,
            'mulai' => '08:00',
            'selesai' => '08:40',
        ]);
        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Matematika',
            'jp_per_minggu' => 4,
        ]);

        foreach (['submitted', 'approved', 'rejected'] as $status) {
            PengajuanJadwal::create([
                'guru_id' => $guruId,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'hari_id' => $hari->id,
                'jam_pelajaran_id' => $jam->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'status' => $status,
                'catatan' => $status === 'rejected' ? 'Pilih waktu lain' : null,
            ]);
        }

        $this->actingAs($teacher)
            ->get(route('guru-bidang.status-validasi.index'))
            ->assertOk()
            ->assertViewIs('guru.status-validasi.index')
            ->assertViewHas('jadwals', fn ($jadwals) => $jadwals->total() === 3)
            ->assertSee('dt-guru-status-validasi')
            ->assertSee('data-dt-filter-dropdown', false)
            ->assertSee('IV-A')
            ->assertSee('Pending')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak');

        $this->get(route('guru-bidang.status-validasi.index', [
            'search' => 'Matematika',
            'status' => ['approved'],
        ]))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertViewHas('jadwals', fn ($jadwals) => $jadwals->total() === 1);
    }
}
