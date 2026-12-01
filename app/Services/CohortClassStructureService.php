<?php

namespace App\Services;

use App\Helpers\TingkatKelasHelper;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use Illuminate\Validation\ValidationException;

class CohortClassStructureService
{
    public function ensureEntryGradeForYear(string $tahunAjaran): KelasGrup
    {
        $tahunAngkatan = (int) explode('/', $tahunAjaran, 2)[0];
        $angkatan = Angkatan::firstOrCreate(
            ['tahun' => $tahunAngkatan],
            ['keterangan' => 'Angkatan ' . $tahunAjaran]
        );

        return $this->ensureEntryGrade($angkatan);
    }

    public function ensureEntryGrade(Angkatan $angkatan): KelasGrup
    {
        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::firstOrCreate([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $template = KelasGrup::query()
            ->whereHas('kelasMaster', fn ($query) => $query->where('tingkat', 'I'))
            ->whereHas('angkatan', fn ($query) => $query->where('tahun', '<', $angkatan->tahun))
            ->whereHas('kelas')
            ->with(['angkatan', 'kelas'])
            ->get()
            ->sortByDesc(fn (KelasGrup $group) => $group->angkatan?->tahun)
            ->first();

        $namaRombel = $template
            ? $template->kelas->pluck('nama_kelas')->all()
            : ['IA', 'IB', 'IC', 'ID'];

        foreach ($namaRombel as $namaKelas) {
            $this->firstOrCreateRoom($kelasGrup, $namaKelas);
        }

        return $kelasGrup;
    }

    /**
     * Returns the destination room keyed by each source room ID.
     *
     * @return array<int, Kelas>
     */
    public function ensureNextGrade(KelasGrup $sourceGroup): array
    {
        $sourceGroup->loadMissing(['kelasMaster', 'kelas']);
        $sourceGrade = $sourceGroup->kelasMaster?->tingkat;
        $targetGrade = $sourceGrade ? TingkatKelasHelper::berikutnya($sourceGrade) : null;

        if (!$targetGrade || $targetGrade === 'LULUS') {
            return [];
        }

        $targetMaster = KelasMaster::firstOrCreate(['tingkat' => $targetGrade]);
        $targetGroup = KelasGrup::firstOrCreate([
            'angkatan_id' => $sourceGroup->angkatan_id,
            'kelas_master_id' => $targetMaster->id,
        ]);
        $targetRooms = [];

        foreach ($sourceGroup->kelas as $sourceRoom) {
            $suffix = $this->roomSuffix($sourceRoom->nama_kelas, $sourceGrade);
            $targetRoom = $this->firstOrCreateRoom($targetGroup, $targetGrade . $suffix);

            if ($targetRoom->trashed()) {
                $targetRoom->restore();
            }

            $targetRooms[$sourceRoom->id] = $targetRoom;
        }

        return $targetRooms;
    }

    private function firstOrCreateRoom(KelasGrup $kelasGrup, string $namaKelas): Kelas
    {
        return Kelas::withTrashed()->firstOrCreate([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => $namaKelas,
        ]);
    }

    private function roomSuffix(string $namaKelas, string $tingkat): string
    {
        if (!preg_match('/^' . preg_quote($tingkat, '/') . '([A-Z]+)$/', strtoupper($namaKelas), $matches)) {
            throw ValidationException::withMessages([
                'kelas' => "Nama rombel {$namaKelas} tidak sesuai dengan tingkat {$tingkat}.",
            ]);
        }

        return $matches[1];
    }
}
