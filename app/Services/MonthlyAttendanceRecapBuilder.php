<?php

namespace App\Services;

use App\Models\AbsensiSiswa;
use App\Models\PengajuanJadwal;
use App\Models\TahunAjaran;
use Carbon\Carbon;

class MonthlyAttendanceRecapBuilder
{
    public function periodOptions(): array
    {
        $academicYear = TahunAjaran::current()?->tahun;
        if (! is_string($academicYear) || ! preg_match('/^(\d{4})\/(\d{4})$/', $academicYear, $parts)) {
            return [];
        }

        $options = [];
        foreach ([(int) $parts[1], (int) $parts[2]] as $year) {
            for ($month = 1; $month <= 12; $month++) {
                $options[] = sprintf('%04d-%02d', $year, $month);
            }
        }

        return $options;
    }

    public function defaultPeriod(array $periodOptions): string
    {
        $currentPeriod = now()->format('Y-m');

        return in_array($currentPeriod, $periodOptions, true)
            ? $currentPeriod
            : ($periodOptions[0] ?? $currentPeriod);
    }

    public function build(int $guruId, array $filters, bool $paginate = true): array
    {
        $activeYear = TahunAjaran::current();
        $periodOptions = $this->periodOptions();
        $period = $filters['period'] ?? $this->defaultPeriod($periodOptions);
        [$year, $month] = array_map('intval', explode('-', $period));

        $kelasDiampu = PengajuanJadwal::with(['kelas', 'mapel'])
            ->where('guru_id', $guruId)
            ->whereIn('status', ['approved', 'published'])
            ->where('tahun_ajaran_id', $activeYear?->id)
            ->get()
            ->unique(fn ($jadwal) => $jadwal->kelas_id . '-' . $jadwal->mapel_id)
            ->values();
        $kelasList = $kelasDiampu->pluck('kelas')->filter()->unique('id')->values();

        $kelasId = $kelasList->firstWhere('id', $filters['kelas_id'] ?? null)?->id
            ?? $kelasList->first()?->id;
        $mapels = $kelasDiampu->where('kelas_id', $kelasId)
            ->pluck('mapel')->filter()->unique('id')->values();
        $mapelId = $mapels->firstWhere('id', $filters['mapel_id'] ?? null)?->id
            ?? $mapels->first()?->id;
        $selected = $kelasDiampu->first(fn ($jadwal) =>
            (int) $jadwal->kelas_id === (int) $kelasId
            && (int) $jadwal->mapel_id === (int) $mapelId
        );

        $periods = $activeYear
            ? TahunAjaran::query()
                ->where('tahun', $activeYear->tahun)
                ->whereIn('status', ['aktif', 'selesai'])
                ->get(['id', 'tahun', 'semester', 'tanggal_mulai', 'tanggal_akhir'])
            : collect();
        $periodAcademicIds = $this->academicPeriodIds($year, $month, (string) ($activeYear?->tahun ?? ''), $periods);
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $holidays = app(NationalHolidayCalendar::class)->holidaysForMonth($year, $month);
        $schedules = collect();

        if ($selected && $periodAcademicIds->isNotEmpty()) {
            $schedules = PengajuanJadwal::with(['hari', 'jamPelajaran'])
                ->where('guru_id', $guruId)
                ->where('kelas_id', $selected->kelas_id)
                ->where('mapel_id', $selected->mapel_id)
                ->whereIn('tahun_ajaran_id', $periodAcademicIds)
                ->whereIn('status', ['approved', 'published'])
                ->get()
                ->sortBy(fn ($jadwal) => $jadwal->jamPelajaran?->mulai ?? '')
                ->values();
        }

        $weekdayNumbers = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            'sabtu' => 6,
            'minggu' => 7,
        ];
        $dateSessions = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $weekday = Carbon::create($year, $month, $day)->dayOfWeekIso;
            $dateSessions[$day] = array_key_exists($day, $holidays)
                ? collect()
                : $schedules->filter(fn ($schedule) =>
                    ($weekdayNumbers[mb_strtolower((string) $schedule->hari?->nama)] ?? null) === $weekday
                )->values();
        }

        $placementQuery = $selected
            ? $selected->kelas->siswaAktif($activeYear?->id)->with('siswa')
            : null;
        $search = trim((string) ($filters['search'] ?? ''));
        if ($placementQuery && $search !== '') {
            $placementQuery->whereHas('siswa', function ($query) use ($search) {
                $query->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%')
                    ->orWhere('nisn', 'like', '%' . $search . '%');
            });
        }

        $penempatan = $placementQuery
            ? ($paginate
                ? $placementQuery->orderBy('id')->paginate(50)->withQueryString()
                : $placementQuery->orderBy('id')->get())
            : collect();
        $scheduleIds = collect($dateSessions)->flatten()->pluck('id')->unique()->values();
        $absensiByKey = collect();

        if ($penempatan->isNotEmpty() && $scheduleIds->isNotEmpty()) {
            $absensiByKey = AbsensiSiswa::query()
                ->whereIn('siswa_id', $penempatan->pluck('siswa_id'))
                ->where('kelas_id', $selected->kelas_id)
                ->whereIn('jadwal_id', $scheduleIds)
                ->whereIn('tahun_ajaran_id', $periodAcademicIds)
                ->whereBetween('tanggal', [
                    Carbon::create($year, $month, 1)->toDateString(),
                    Carbon::create($year, $month, $daysInMonth)->toDateString(),
                ])
                ->get()
                ->keyBy(fn ($attendance) =>
                    $attendance->siswa_id . ':' . Carbon::parse($attendance->tanggal)->day . ':' . $attendance->jadwal_id
                );
        }

        $rekap = [];
        foreach ($penempatan as $placement) {
            $days = [];
            $totals = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
            $scheduledMeetings = 0;
            $placementStart = $placement->tanggal_masuk
                ? Carbon::parse($placement->tanggal_masuk)->toDateString()
                : null;

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $sessionRows = [];
                $date = Carbon::create($year, $month, $day)->toDateString();
                $placementCoversDate = ! $placementStart || $placementStart <= $date;

                if ($placementCoversDate) {
                    foreach ($dateSessions[$day] as $schedule) {
                        $scheduledMeetings++;
                        $attendance = $absensiByKey->get(
                            $placement->siswa_id . ':' . $day . ':' . $schedule->id
                        );
                        if ($attendance && array_key_exists($attendance->status, $totals)) {
                            $totals[$attendance->status]++;
                        }

                        $sessionRows[] = [
                            'jadwal' => $schedule,
                            'absensi' => $attendance,
                        ];
                    }
                }

                $days[$day] = [
                    'holiday' => $holidays[$day] ?? null,
                    'sessions' => $sessionRows,
                ];
            }

            $rekap[] = [
                'siswa' => $placement->siswa,
                'days' => $days,
                'hadir' => $totals['hadir'],
                'izin' => $totals['izin'],
                'sakit' => $totals['sakit'],
                'alpha' => $totals['alpha'],
                'percentage' => $scheduledMeetings > 0
                    ? round(($totals['hadir'] / $scheduledMeetings) * 100, 1)
                    : null,
                'scheduled_meetings' => $scheduledMeetings,
            ];
        }

        $monthLabel = Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y');

        return [
            'tahunAjaranAktif' => $activeYear,
            'kelasDiampu' => $kelasDiampu,
            'kelasList' => $kelasList,
            'mapels' => $mapels,
            'kelasId' => $kelasId,
            'mapelId' => $mapelId,
            'selected' => $selected,
            'period' => $period,
            'periodOptions' => $periodOptions,
            'periodAcademicIds' => $periodAcademicIds,
            'tahun' => $year,
            'bulan' => $month,
            'monthLabel' => $monthLabel,
            'jumlahHari' => $daysInMonth,
            'holidays' => $holidays,
            'dateSessions' => $dateSessions,
            'penempatan' => $penempatan,
            'rekap' => $rekap,
            'siswaCount' => $paginate && $placementQuery ? $penempatan->total() : $penempatan->count(),
            'search' => $search,
            'filterCriteria' => [
                ['name' => 'search', 'label' => 'Pencarian', 'value' => $search],
                ['name' => 'kelas_id', 'label' => 'Kelas', 'value' => $kelasId, 'display' => $selected?->kelas?->nama_kelas_label ?? '-'],
                ['name' => 'mapel_id', 'label' => 'Mapel', 'value' => $mapelId, 'display' => $selected?->mapel?->nama_mapel ?? '-'],
                ['name' => 'period', 'label' => 'Periode', 'value' => $period, 'display' => $monthLabel],
            ],
        ];
    }

    private function academicPeriodIds(int $calendarYear, int $month, string $academicYear, $periods)
    {
        if (! preg_match('/^(\d{4})\/(\d{4})$/', $academicYear, $parts)) {
            return collect();
        }

        $academicStart = (int) $parts[1];
        $academicEnd = (int) $parts[2];
        if (! in_array($calendarYear, [$academicStart, $academicEnd], true)) {
            return collect();
        }

        $monthStart = Carbon::create($calendarYear, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();

        return $periods->filter(function ($period) use ($calendarYear, $academicStart, $academicEnd, $monthStart, $monthEnd) {
            $semester = mb_strtolower((string) $period->semester);
            if (str_contains($semester, 'ganjil')) {
                $defaultStart = Carbon::create($academicStart, 7, 1);
                $defaultEnd = Carbon::create($academicStart, 12, 31);
            } elseif (str_contains($semester, 'genap')) {
                $defaultStart = Carbon::create($academicEnd, 1, 1);
                $defaultEnd = Carbon::create($academicEnd, 6, 30);
            } else {
                return false;
            }

            $periodStart = $period->tanggal_mulai
                ? Carbon::parse($period->tanggal_mulai)->startOfDay()
                : $defaultStart->startOfDay();
            $periodEnd = $period->tanggal_akhir
                ? Carbon::parse($period->tanggal_akhir)->endOfDay()
                : $defaultEnd->endOfDay();

            return $periodStart->lte($monthEnd) && $periodEnd->gte($monthStart);
        })->pluck('id')->values();
    }
}
