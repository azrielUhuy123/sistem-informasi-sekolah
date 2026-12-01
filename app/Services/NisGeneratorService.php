<?php

namespace App\Services;

use App\Models\PenempatanSiswa;
use App\Models\PpdbPendaftar;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NisGeneratorService
{
    /**
     * Preview NIS yang akan di-generate tanpa menyimpan ke database.
     *
     * @return array<int, array{siswa_id: int, nama: string, rombel: string, nis_preview: string}>
     */
    public function preview(TahunAjaran $tahunAjaran): array
    {
        [$prefixLengkap, $urut] = $this->resolvePrefix($tahunAjaran);

        $result = [];
        foreach ($this->buildQuery($tahunAjaran)->get() as $penempatan) {
            $siswa = $penempatan->siswa;
            if (!$siswa || $siswa->nis !== null) {
                continue;
            }

            $result[] = [
                'siswa_id' => $siswa->id,
                'nama' => $siswa->nama,
                'rombel' => $penempatan->kelas?->nama_kelas_label ?? '-',
                'nis_preview' => $prefixLengkap . str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            ];
            $urut++;
        }

        return $result;
    }

    /**
     * Generate NIS batch secara atomik berdasarkan urutan rombel (A -> B -> C -> D)
     * lalu urutan abjad nama siswa di dalam setiap rombel.
     *
     * @return array{generated: int, skipped: int, generated_student_ids: array<int, int>}
     */
    public function generateBatch(TahunAjaran $tahunAjaran): array
    {
        [$prefixLengkap, $urut] = $this->resolvePrefix($tahunAjaran);

        $generated = 0;
        $skipped = 0;
        $generatedStudentIds = [];

        foreach ($this->buildQuery($tahunAjaran)->get() as $penempatan) {
            $siswa = Siswa::with('user')
                ->whereKey($penempatan->siswa_id)
                ->whereNull('nis')
                ->lockForUpdate()
                ->first();

            if (!$siswa) {
                $skipped++;
                continue;
            }

            $nis = $prefixLengkap . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);

            $siswa->update(['nis' => $nis]);

            if ($siswa->user) {
                $siswa->user->update(['username' => $nis]);
            }

            $generatedStudentIds[] = (int) $siswa->id;
            $urut++;
            $generated++;
        }

        return [
            'generated' => $generated,
            'skipped' => $skipped,
            'generated_student_ids' => $generatedStudentIds,
        ];
    }

    /**
     * Hitung jumlah siswa PPDB yang sudah dikonfirmasi daftar ulang
     * namun belum ditempatkan ke kelas pada tahun ajaran terkait.
     */
    public function countBelumDitempatkan(TahunAjaran $tahunAjaran): int
    {
        return PpdbPendaftar::where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', 'diterima')
            ->whereNotNull('siswa_id')
            ->whereHas('siswa', fn ($q) => $q->whereNull('nis'))
            ->whereDoesntHave('siswa.penempatan', function ($q) use ($tahunAjaran) {
                $q->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->whereNull('tanggal_keluar');
            })
            ->count();
    }

    /**
     * Hitung nomor urut NIS berikutnya untuk prefix tertentu (misal "2627.1.").
     * Menggunakan LENGTH(nis) DESC agar aman jika urutan melebihi 999.
     */
    public function nextUrut(string $prefixLengkap): int
    {
        $query = Siswa::withTrashed()
            ->where('nis', 'like', $prefixLengkap . '%')
            ->whereNotNull('nis')
            ->orderByRaw('LENGTH(nis) DESC')
            ->orderByDesc('nis');

        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $lastNis = $query->value('nis');

        if (!$lastNis) {
            return 1;
        }

        $dotPos = strrpos($lastNis, '.');
        $lastUrut = $dotPos !== false
            ? (int) substr($lastNis, $dotPos + 1)
            : (int) substr($lastNis, -3);

        return $lastUrut + 1;
    }

    /**
     * Format prefix tahun ajaran dan tingkat masuk (misal 2026/2027 tingkat 1 -> "2627.1.").
     */
    public function buildPrefixLengkap(TahunAjaran $tahunAjaran, int $tingkat = 1): string
    {
        if (!preg_match('/(\d{4})\/(\d{4})/', (string) $tahunAjaran->tahun, $match)) {
            throw new \InvalidArgumentException('Format tahun ajaran tidak valid.');
        }

        $prefix = substr($match[1], -2) . substr($match[2], -2);

        return $prefix . '.' . $tingkat . '.';
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolvePrefix(TahunAjaran $tahunAjaran): array
    {
        $prefixLengkap = $this->buildPrefixLengkap($tahunAjaran, 1);
        $urut = $this->nextUrut($prefixLengkap);

        return [$prefixLengkap, $urut];
    }

    /**
     * Query penempatan siswa tingkat I yang belum memiliki NIS,
     * diurutkan berdasarkan rombel (A -> B -> C -> D) lalu abjad nama siswa.
     */
    private function buildQuery(TahunAjaran $tahunAjaran): Builder
    {
        return PenempatanSiswa::with(['siswa', 'kelas.kelasGrup.kelasMaster'])
            ->where('penempatan_siswa.tahun_ajaran_id', $tahunAjaran->id)
            ->whereNull('penempatan_siswa.tanggal_keluar')
            ->whereHas('siswa', fn ($q) => $q->whereNull('nis'))
            ->whereHas('kelas.kelasGrup.kelasMaster', fn ($q) => $q->where('tingkat', 'I'))
            ->join('kelas', 'penempatan_siswa.kelas_id', '=', 'kelas.id')
            ->join('siswa', 'penempatan_siswa.siswa_id', '=', 'siswa.id')
            ->whereNull('kelas.deleted_at')
            ->whereNull('siswa.deleted_at')
            ->orderByRaw('LENGTH(kelas.nama_kelas) ASC')
            ->orderBy('kelas.nama_kelas', 'asc')
            ->orderByRaw('LOWER(siswa.nama) ASC')
            ->orderBy('siswa.nama', 'asc')
            ->orderBy('siswa.id', 'asc')
            ->select('penempatan_siswa.*');
    }
}
