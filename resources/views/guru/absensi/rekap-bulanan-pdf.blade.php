<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi {{ $monthLabel }}</title>
    <style>
        @page { margin: 14px; }
        body { font-family: sans-serif; font-size: 7px; }
        h2, p { margin: 0 0 5px; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border: 1px solid #777; padding: 3px 2px; text-align: center; }
        th { background: #eaf0f6; }
        .student { text-align: left; min-width: 100px; }
        .holiday { background: #f3e8e8; color: #8b3333; }
    </style>
</head>
<body>
    <h2>Rekapitulasi Absensi Bulanan</h2>
    <p>Kelas: {{ $selected?->kelas?->nama_kelas_label ?? '-' }} | Mapel: {{ $selected?->mapel?->nama_mapel ?? '-' }} | Periode: {{ $monthLabel }}</p>
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Nama &amp; NIS</th>
                @for ($day = 1; $day <= $jumlahHari; $day++)
                    <th>{{ $day }}</th>
                @endfor
                <th rowspan="2">H</th><th rowspan="2">I</th><th rowspan="2">S</th><th rowspan="2">A</th><th rowspan="2">%</th>
            </tr>
            <tr>
                @for ($day = 1; $day <= $jumlahHari; $day++)
                    <th>{{ \Carbon\Carbon::create($tahun, $bulan, $day)->locale('id')->translatedFormat('D') }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach ($rekap as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="student">{{ $row['siswa']?->nama ?? '-' }} ({{ $row['siswa']?->nis ?? '-' }})</td>
                    @for ($day = 1; $day <= $jumlahHari; $day++)
                        @php($dayData = $row['days'][$day])
                        <td @class(['holiday' => $dayData['holiday']])>
                            @if ($dayData['holiday'])
                                Libur
                            @else
                                {{ collect($dayData['sessions'])->map(fn ($session) => strtoupper(substr($session['absensi']?->status ?? '-', 0, 1)))->implode('/') }}
                            @endif
                        </td>
                    @endfor
                    <td>{{ $row['hadir'] }}</td><td>{{ $row['izin'] }}</td><td>{{ $row['sakit'] }}</td><td>{{ $row['alpha'] }}</td>
                    <td>{{ $row['percentage'] === null ? '-' : $row['percentage'] . '%' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
