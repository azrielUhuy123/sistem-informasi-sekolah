<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MonthlyAttendanceRecapExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $rowNumber = 0;

    public function __construct(
        private array $rows,
        private int $daysInMonth
    ) {
    }

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return array_merge(
            ['No', 'Nama Siswa', 'NIS'],
            range(1, $this->daysInMonth),
            ['H', 'I', 'S', 'A', '%']
        );
    }

    public function map($row): array
    {
        $dayValues = [];
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $date = $row['days'][$day];
            if ($date['holiday']) {
                $dayValues[] = 'Libur';
                continue;
            }

            $dayValues[] = collect($date['sessions'])
                ->map(fn ($session) => match ($session['absensi']?->status) {
                    'hadir' => 'H',
                    'sakit' => 'S',
                    'izin' => 'I',
                    'alpha' => 'A',
                    default => '-',
                })
                ->implode(' / ');
        }

        return array_merge(
            [
                ++$this->rowNumber,
                $row['siswa']?->nama ?? '-',
                (string) ($row['siswa']?->nis ?? ''),
            ],
            $dayValues,
            [
                $row['hadir'],
                $row['izin'],
                $row['sakit'],
                $row['alpha'],
                $row['percentage'] === null ? '-' : $row['percentage'] . '%',
            ]
        );
    }
}
