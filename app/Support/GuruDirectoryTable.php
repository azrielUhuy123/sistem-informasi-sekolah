<?php

namespace App\Support;

use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class GuruDirectoryTable
{
    private const STATUS_OPTIONS = ['Wali Kelas', 'Guru Bidang'];
    private const MAPEL_OPTIONS = ['0 Mapel', '1 Mapel', '2 Mapel', '3 Mapel', '4+ Mapel'];
    private const CLASS_OPTIONS = ['0 Kelas', '1–4 Kelas', '5–7 Kelas', '8–14 Kelas', '15+ Kelas'];
    private const PER_PAGE = 10;

    public static function paginate(Request $request): LengthAwarePaginator
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $gurus = Guru::with([
            'pegawai',
            'waliKelas.kelas',
            'pengampuMapel.mapel',
            'pengampuMapel.kelas',
        ])
            ->latest()
            ->get()
            ->map(function (Guru $guru) {
                $isWaliKelas = (bool) $guru->waliKelas;
                $jumlahMapel = $isWaliKelas
                    ? 4
                    : $guru->pengampuMapel
                        ->filter(fn ($pengampu) => $pengampu->mapel)
                        ->unique('mapel_id')
                        ->count();

                $kelasWali = $guru->waliKelas?->kelas;
                $kelasMengajar = $guru->pengampuMapel
                    ->pluck('kelas')
                    ->filter()
                    ->unique('id');

                $semuaKelas = collect();
                if ($kelasWali) {
                    $semuaKelas->push($kelasWali);
                }

                foreach ($kelasMengajar as $kelas) {
                    if (!$kelasWali || $kelas->id != $kelasWali->id) {
                        $semuaKelas->push($kelas);
                    }
                }

                $jumlahKelas = $semuaKelas->count();
                $guru->filter_status = $isWaliKelas ? 'Wali Kelas' : 'Guru Bidang';
                $guru->filter_mapel = match (true) {
                    $jumlahMapel === 0 => '0 Mapel',
                    $jumlahMapel === 1 => '1 Mapel',
                    $jumlahMapel === 2 => '2 Mapel',
                    $jumlahMapel === 3 => '3 Mapel',
                    default => '4+ Mapel',
                };
                $guru->filter_kelas = match (true) {
                    $jumlahKelas === 0 => '0 Kelas',
                    $jumlahKelas <= 4 => '1–4 Kelas',
                    $jumlahKelas <= 7 => '5–7 Kelas',
                    $jumlahKelas <= 14 => '8–14 Kelas',
                    default => '15+ Kelas',
                };
                $guru->jumlah_mapel = $jumlahMapel;
                $guru->jumlah_kelas = $jumlahKelas;

                return $guru;
            });

        $keyword = mb_strtolower(trim($validated['q'] ?? ''));
        if ($keyword !== '') {
            $gurus = $gurus->filter(function (Guru $guru) use ($keyword) {
                $nama = mb_strtolower($guru->pegawai?->nama ?? '');
                $nip = mb_strtolower($guru->pegawai?->nip ?? '');

                return str_contains($nama, $keyword)
                    || str_contains($nip, $keyword);
            });
        }

        $gurus = self::filter($request, $gurus, 'status', self::STATUS_OPTIONS, 'filter_status');
        $gurus = self::filter($request, $gurus, 'mapel_count', self::MAPEL_OPTIONS, 'filter_mapel');
        $gurus = self::filter($request, $gurus, 'class_count', self::CLASS_OPTIONS, 'filter_kelas')
            ->values();

        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $gurus->forPage($currentPage, self::PER_PAGE)->values(),
            $gurus->count(),
            self::PER_PAGE,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    private static function filter(
        Request $request,
        Collection $gurus,
        string $parameter,
        array $allowed,
        string $attribute
    ): Collection {
        $rawValues = $request->input($parameter, []);
        $values = is_array($rawValues) ? $rawValues : (filled($rawValues) ? [$rawValues] : []);
        $values = array_map(
            static fn ($value) => is_scalar($value) ? (string) $value : '',
            $values
        );
        $selected = array_values(array_unique(array_filter(
            $values,
            static fn ($value) => in_array($value, $allowed, true)
        )));

        if ($selected === []) {
            return $gurus;
        }

        return $gurus->filter(
            fn (Guru $guru) => in_array($guru->{$attribute}, $selected, true)
        );
    }
}
