<?php

namespace App\Exports;

use App\Models\Kelas;
use App\Models\PenempatanSiswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class KelasExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting
{
    protected $kelasGrup;

    private int $rowNumber = 0;

    public function __construct($kelasGrup)
    {
        $this->kelasGrup = $kelasGrup;
    }

    public function collection()
    {
        $tahunAktif = TahunAjaran::current();

        $kelasIds = Kelas::where(
            'kelas_grup_id',
            $this->kelasGrup->id
        )->pluck('id');

        return PenempatanSiswa::with([
                'siswa',
                'kelas',
            ])
            ->whereIn('kelas_id', $kelasIds)
            ->where('tahun_ajaran_id', $tahunAktif->id)
            ->whereNull('tanggal_keluar')
            ->orderBy('kelas_id')
            ->orderBy('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama',
            'Kelas',
            'JK',
            'Tanggal Lahir',
            'Alamat',
        ];
    }

    public function map($item): array
    {
        $tanggalLahir = $item->siswa?->tanggal_lahir;

        return [
            ++$this->rowNumber,
            $item->siswa?->nis,
            $item->siswa?->nisn,
            $item->siswa?->nama,
            $item->kelas?->nama_kelas_label,
            $item->siswa?->jenis_kelamin,
            $tanggalLahir ? Carbon::parse($tanggalLahir)->format('d/m/Y') : null,
            $item->siswa?->alamat,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
        ];
    }
}