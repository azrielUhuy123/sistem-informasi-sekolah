<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class RombelSiswaExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting
{
    private int $rowNumber = 0;

    public function __construct(private Collection $placements)
    {
    }

    public function collection(): Collection
    {
        return $this->placements;
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama Siswa',
            'Rombel',
            'Jenis Kelamin',
            'Tanggal Lahir',
        ];
    }

    public function map($placement): array
    {
        $tanggalLahir = $placement->siswa?->tanggal_lahir;

        return [
            ++$this->rowNumber,
            (string) ($placement->siswa?->nis ?? ''),
            (string) ($placement->siswa?->nisn ?? ''),
            $placement->siswa?->nama,
            $placement->kelas?->nama_kelas_label,
            $placement->siswa?->jenis_kelamin,
            $tanggalLahir ? Carbon::parse($tanggalLahir)->format('d/m/Y') : null,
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
