<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SemesterAttendanceRecapExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $rowNumber = 0;

    public function __construct(
        private array $rows,
        private array $months
    ) {
    }

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        $headings = ['No', 'Nama Siswa', 'NIS'];
        foreach ($this->months as $month) {
            foreach (['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'alpha' => 'A'] as $letter) {
                $headings[] = strtoupper($month['label']) . ' ' . $letter;
            }
        }

        return array_merge($headings, ['Total H', 'Total I', 'Total S', 'Total A', 'Persentase']);
    }

    public function map($row): array
    {
        $monthValues = [];
        foreach ($this->months as $month) {
            foreach (['hadir', 'sakit', 'izin', 'alpha'] as $status) {
                $monthValues[] = $row['months'][$month['period']][$status] ?? 0;
            }
        }

        return array_merge(
            [
                ++$this->rowNumber,
                $row['siswa']?->nama ?? '-',
                (string) ($row['siswa']?->nis ?? ''),
            ],
            $monthValues,
            [
                $row['totals']['hadir'],
                $row['totals']['izin'],
                $row['totals']['sakit'],
                $row['totals']['alpha'],
                $row['percentage'] === null ? '-' : number_format($row['percentage'], 1) . '%',
            ]
        );
    }
}
