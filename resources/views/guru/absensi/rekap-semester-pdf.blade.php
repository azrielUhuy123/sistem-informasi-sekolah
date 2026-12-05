<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi Semester</title>
    <style>
        @page { margin: 14px; }
        body { font-family: sans-serif; font-size: 7px; }
        h2, p { margin: 0 0 5px; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border: 1px solid #777; padding: 3px 2px; text-align: center; }
        th { background: #eaf0f6; }
        .student { text-align: left; min-width: 100px; }
        .summary { background: #f3f6f8; font-weight: bold; }
        .empty { text-align: center; }
    </style>
</head>
<body>
    <h2>Rekapitulasi Absensi Semester</h2>
    <p>
        Kelas: {{ $selected?->kelas?->nama_kelas_label ?? '-' }} |
        Mapel: {{ $selected?->mapel?->nama_mapel ?? '-' }} |
        Periode: {{ $semesterLabel }} {{ $semesterYear ?? '' }}
    </p>
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Nama &amp; NIS</th>
                @foreach ($months as $month)
                    <th colspan="4">{{ strtoupper($month['label']) }} ({{ $month['effective_days'] }} hari)</th>
                @endforeach
                <th class="summary" rowspan="2">H</th>
                <th class="summary" rowspan="2">I</th>
                <th class="summary" rowspan="2">S</th>
                <th class="summary" rowspan="2">A</th>
                <th class="summary" rowspan="2">%</th>
            </tr>
            <tr>
                @foreach ($months as $month)
                    <th>H</th><th>S</th><th>I</th><th>A</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="student">{{ $row['siswa']?->nama ?? '-' }} ({{ $row['siswa']?->nis ?? '-' }})</td>
                    @foreach ($months as $month)
                        @foreach (['hadir', 'sakit', 'izin', 'alpha'] as $status)
                            <td>{{ $row['months'][$month['period']][$status] ?? 0 }}</td>
                        @endforeach
                    @endforeach
                    <td class="summary">{{ $row['totals']['hadir'] }}</td>
                    <td class="summary">{{ $row['totals']['izin'] }}</td>
                    <td class="summary">{{ $row['totals']['sakit'] }}</td>
                    <td class="summary">{{ $row['totals']['alpha'] }}</td>
                    <td class="summary">{{ $row['percentage'] === null ? '-' : number_format($row['percentage'], 1) . '%' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ 7 + count($months) * 4 }}">Tidak ada siswa yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
