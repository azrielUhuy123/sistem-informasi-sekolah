<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class NisPreviewExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting
{
    private int $rowNumber = 0;

    public function __construct(private array $rows)
    {
    }

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return [
            'No',
            'Rombel',
            'Nama Siswa',
            'NIS Preview',
        ];
    }

    public function map($row): array
    {
        return [
            ++$this->rowNumber,
            $row['rombel'],
            $row['nama'],
            (string) $row['nis_preview'],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
