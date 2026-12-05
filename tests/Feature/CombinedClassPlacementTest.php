<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PindahanPendaftar;
use App\Models\PpdbPendaftar;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CombinedClassPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_page_only_shows_categories_granted_by_assignment(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $angkatan = Angkatan::create([
            'tahun' => 2026,
            'keterangan' => 'Angkatan 2026',
        ]);
        $ppdb = $this->makePpdbPendaftar(
            $tahunAjaran,
            $this->makeSiswa($angkatan, 'Siswa PPDB Uji')
        );
        $pindahan = $this->makePindahanPendaftar(
            $tahunAjaran,
            $this->makeSiswa($angkatan, 'Siswa Pindahan Uji')
        );

        $combinedOperator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.class_placement',
            'operator.ppdb.pindahan_class_placement',
        ]);
        $this->actingAs($combinedOperator)
            ->get(route('ppdb.penempatan-kelas.index'))
            ->assertOk()
            ->assertSee($ppdb->no_pendaftaran)
            ->assertSee($pindahan->no_pendaftaran);

        $this->get(route('ppdb.penempatan-kelas.index', [
            'source' => ['ppdb'],
        ]))
            ->assertOk()
            ->assertSee($ppdb->no_pendaftaran)
            ->assertDontSee($pindahan->no_pendaftaran)
            ->assertSee('Asal: PPDB');

        $this->get(route('ppdb.penempatan-kelas.index', [
            'source' => ['pindahan'],
        ]))
            ->assertOk()
            ->assertSee($pindahan->no_pendaftaran)
            ->assertDontSee($ppdb->no_pendaftaran)
            ->assertSee('Asal: Pindahan');

        $ppdbOperator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.class_placement',
        ]);
        $this->actingAs($ppdbOperator)
            ->get(route('ppdb.penempatan-kelas.index'))
            ->assertOk()
            ->assertSee($ppdb->no_pendaftaran)
            ->assertDontSee($pindahan->no_pendaftaran);
        $this->get(route('ppdb.penempatan-kelas.index', [
            'source' => ['pindahan'],
        ]))
            ->assertForbidden();

        $pindahanOperator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.pindahan_class_placement',
        ]);
        $this->actingAs($pindahanOperator)
            ->get(route('ppdb.penempatan-kelas.index'))
            ->assertOk()
            ->assertSee($pindahan->no_pendaftaran)
            ->assertDontSee($ppdb->no_pendaftaran);

        $this->get(route('ppdb.pindahan.penempatan-kelas.index'))
            ->assertRedirect(route('ppdb.penempatan-kelas.index'));
    }

    public function test_transfer_class_must_match_the_target_grade(): void
    {
        $tahunAjaran = $this->makeTahunAjaran();
        $angkatan = Angkatan::create([
            'tahun' => 2026,
            'keterangan' => 'Angkatan 2026',
        ]);
        $siswa = $this->makeSiswa($angkatan, 'Siswa Pindahan Uji');
        $pendaftar = $this->makePindahanPendaftar($tahunAjaran, $siswa);
        $operator = $this->createAssignedTeacher('ppdb', [
            'operator.ppdb.pindahan_class_placement',
        ]);
        $kelasMaster = KelasMaster::create(['tingkat' => 'III']);
        $kelasGrup = KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
        $kelas = Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => 'IIIA',
        ]);
        $kelasMasterTujuan = KelasMaster::create(['tingkat' => 'IV']);
        $kelasGrupTujuan = KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMasterTujuan->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
        Kelas::create([
            'kelas_grup_id' => $kelasGrupTujuan->id,
            'nama_kelas' => 'IVA',
        ]);

        $this->actingAs($operator)
            ->get(route('ppdb.penempatan-kelas.index'))
            ->assertOk()
            ->assertSee('IV-A')
            ->assertDontSee('III-A');

        $this->actingAs($operator)
            ->post(route('ppdb.pindahan.penempatan-kelas.simpan', $pendaftar), [
                'kelas_id' => $kelas->id,
            ])
            ->assertRedirect()
            ->assertSessionHas(
                'error',
                'Siswa pindahan hanya dapat ditempatkan pada kelas tingkat IV.'
            );

        $this->assertDatabaseMissing('penempatan_siswa', [
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
    }

    private function makeTahunAjaran(): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
    }

    private function makeSiswa(Angkatan $angkatan, string $nama): Siswa
    {
        return Siswa::create([
            'angkatan_id' => $angkatan->id,
            'nama' => $nama,
            'nis' => null,
            'jenis_kelamin' => 'L',
        ]);
    }

    private function makePpdbPendaftar(TahunAjaran $tahunAjaran, Siswa $siswa): PpdbPendaftar
    {
        $identifier = bin2hex(random_bytes(5));

        return PpdbPendaftar::create([
            'no_pendaftaran' => 'PPDB-PLACEMENT-' . $identifier,
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => 'diterima',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => $siswa->nama,
            'jenis_kelamin' => 'L',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '2018-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat siswa uji',
            'desa' => 'Desa Uji',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
            'siswa_id' => $siswa->id,
        ]);
    }

    private function makePindahanPendaftar(TahunAjaran $tahunAjaran, Siswa $siswa): PindahanPendaftar
    {
        $identifier = bin2hex(random_bytes(5));

        return PindahanPendaftar::create([
            'no_pendaftaran' => 'PIND-PLACEMENT-' . $identifier,
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => 'diterima',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'IV',
            'nama' => $siswa->nama,
            'jenis_kelamin' => 'L',
            'nomor_kk' => '6543210987654321',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '2016-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat siswa uji',
            'desa' => 'Desa Uji',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
            'siswa_id' => $siswa->id,
        ]);
    }
}
