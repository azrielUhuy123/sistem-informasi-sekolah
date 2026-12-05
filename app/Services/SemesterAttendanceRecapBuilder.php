<?php

namespace App\Services;

use App\Models\AbsensiSiswa;
use App\Models\PengajuanJadwal;
use App\Models\TahunAjaran;
use Carbon\Carbon;

class SemesterAttendanceRecapBuilder
{
    private const STATUSES = ['hadir', 'sakit', 'izin', 'alpha'];

    private const MONTH_LABELS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function semesterOptions(): array
    {
        $activeYear = TahunAjaran::current();
        if (! $activeYear) {
            return [];
        }

        return $this->academicPeriods($activeYear)
            ->map(fn ($period) => $this->normalizeSemester((string) $period->semester))
            ->filter()
            ->unique()
            ->mapWithKeys(fn ($semester) => [
                $semester => 'Semester ' . ucfirst($semester),
            ])
            ->all();
    }

    public function build(int $guruId, array $filters, bool $paginate = true): array
    {
        $activeYear = TahunAjaran::current();
        $semesterOptions = $this->semesterOptions();
        $activeSemester = $this->normalizeSemester((string) $activeYear?->semester);
        $semester = $filters['semester'] ?? (
            $activeSemester !== null && array_key_exists($activeSemester, $semesterOptions)
                ? $activeSemester
                : (array_key_first($semesterOptions) ?? '')
        );
        $academicPeriods = $activeYear ? $this->academicPeriods($activeYear) : collect();
        $periodAcademicIds = $academicPeriods
            ->filter(fn ($period) => $this->normalizeSemester((string) $period->semester) === $semester)
            ->pluck('id')
            ->values();
        $yearParts = preg_match('/^(\d{4})\/(\d{4})$/', (string) $activeYear?->tahun, $matches)
            ? [(int) $matches[1], (int) $matches[2]]
            : null;
        $semesterYear = $semester === 'ganjil'
            ? ($yearParts[0] ?? null)
            : ($yearParts[1] ?? null);
        $monthNumbers = match ($semester) {
            'ganjil' => range(7, 12),
            'genap' => range(1, 6),
            default => [],
        };

        $kelasDiampu = $periodAcademicIds->isNotEmpty()
            ? PengajuanJadwal::with(['kelas', 'mapel'])
                ->where('guru_id', $guruId)
                ->whereIn('status', ['approved', 'published'])
                ->whereIn('tahun_ajaran_id', $periodAcademicIds)
                ->get()
                ->unique(fn ($schedule) => $schedule->kelas_id . '-' . $schedule->mapel_id)
                ->values()
            : collect();
        $kelasList = $kelasDiampu->pluck('kelas')->filter()->unique('id')->values();
        $requestedClassId = (int) ($filters['kelas_id'] ?? 0);
        $kelasId = $kelasList->firstWhere('id', $requestedClassId)?->id
            ?? $kelasList->first()?->id;
        $mapels = $kelasDiampu->where('kelas_id', $kelasId)
            ->pluck('mapel')
            ->filter()
            ->unique('id')
            ->values();
        $requestedSubjectId = (int) ($filters['mapel_id'] ?? 0);
        $mapelId = $mapels->firstWhere('id', $requestedSubjectId)?->id
            ?? $mapels->first()?->id;
        $selected = $kelasDiampu->first(fn ($schedule) =>
            (int) $schedule->kelas_id === (int) $kelasId
            && (int) $schedule->mapel_id === (int) $mapelId
        );

        $schedules = collect();
        if ($selected && $periodAcademicIds->isNotEmpty()) {
            $schedules = PengajuanJadwal::with('hari')
                ->where('guru_id', $guruId)
                ->where('kelas_id', $selected->kelas_id)
                ->where('mapel_id', $selected->mapel_id)
                ->whereIn('tahun_ajaran_id', $periodAcademicIds)
                ->whereIn('status', ['approved', 'published'])
                ->get();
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
        $scheduleWeekdays = $schedules->mapWithKeys(fn ($schedule) => [
            $schedule->id => $weekdayNumbers[mb_strtolower((string) $schedule->hari?->nama)] ?? null,
        ]);
        $months = [];
        $sessionIdsByDate = [];
        foreach ($monthNumbers as $monthNumber) {
            if (! $semesterYear) {
                break;
            }

            $period = sprintf('%04d-%02d', $semesterYear, $monthNumber);
            $monthStart = Carbon::create($semesterYear, $monthNumber, 1);
            $daysInMonth = $monthStart->daysInMonth;
            $holidays = app(NationalHolidayCalendar::class)
                ->holidaysForMonth($semesterYear, $monthNumber);
            $effectiveDays = [];

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($semesterYear, $monthNumber, $day);
                $dateKey = $date->toDateString();
                if (array_key_exists($day, $holidays)) {
                    continue;
                }

                $dateScheduleIds = $scheduleWeekdays
                    ->filter(fn ($weekday) => $weekday === $date->dayOfWeekIso)
                    ->keys()
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if ($dateScheduleIds !== []) {
                    $effectiveDays[] = $dateKey;
                    $sessionIdsByDate[$dateKey] = $dateScheduleIds;
                }
            }

            $months[] = [
                'period' => $period,
                'month' => $monthNumber,
                'year' => $semesterYear,
                'label' => self::MONTH_LABELS[$monthNumber],
                'full_label' => $monthStart->copy()->locale('id')->translatedFormat('F Y'),
                'effective_days' => count($effectiveDays),
                'holiday_count' => count($holidays),
            ];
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
        $statsByStudent = [];
        foreach ($penempatan as $placement) {
            foreach ($months as $month) {
                $statsByStudent[$placement->siswa_id][$month['period']] = array_fill_keys(self::STATUSES, 0);
            }
        }

        if ($penempatan->isNotEmpty() && $schedules->isNotEmpty() && $months !== []) {
            $startDate = $months[0]['period'] . '-01';
            $lastMonth = $months[count($months) - 1];
            $endDate = Carbon::create($lastMonth['year'], $lastMonth['month'], 1)
                ->endOfMonth()
                ->toDateString();
            $placementsByStudent = $penempatan->keyBy('siswa_id');
            $scheduleAcademicPeriodIds = $schedules->pluck('tahun_ajaran_id', 'id');
            $attendanceRows = AbsensiSiswa::query()
                ->whereIn('siswa_id', $penempatan->pluck('siswa_id'))
                ->where('kelas_id', $selected->kelas_id)
                ->whereIn('jadwal_id', $schedules->pluck('id'))
                ->whereIn('tahun_ajaran_id', $periodAcademicIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->whereIn('status', self::STATUSES)
                ->get(['siswa_id', 'jadwal_id', 'tahun_ajaran_id', 'tanggal', 'status']);

            foreach ($attendanceRows as $attendance) {
                $date = Carbon::parse($attendance->tanggal)->toDateString();
                if ((int) $scheduleAcademicPeriodIds->get($attendance->jadwal_id) !== (int) $attendance->tahun_ajaran_id) {
                    continue;
                }
                if (! in_array((int) $attendance->jadwal_id, $sessionIdsByDate[$date] ?? [], true)) {
                    continue;
                }

                $placement = $placementsByStudent->get($attendance->siswa_id);
                $placementStart = $placement?->tanggal_masuk
                    ? Carbon::parse($placement->tanggal_masuk)->toDateString()
                    : null;
                if ($placementStart && $date < $placementStart) {
                    continue;
                }

                $period = substr($date, 0, 7);
                $statsByStudent[$attendance->siswa_id][$period][$attendance->status]++;
            }
        }

        $rekap = [];
        foreach ($penempatan as $placement) {
            $studentMonths = [];
            $totals = array_fill_keys(self::STATUSES, 0);
            foreach ($months as $month) {
                $studentMonths[$month['period']] = $statsByStudent[$placement->siswa_id][$month['period']]
                    ?? array_fill_keys(self::STATUSES, 0);
                foreach (self::STATUSES as $status) {
                    $totals[$status] += $studentMonths[$month['period']][$status];
                }
            }

            $placementStart = $placement->tanggal_masuk
                ? Carbon::parse($placement->tanggal_masuk)->toDateString()
                : null;
            $scheduledMeetings = 0;
            foreach ($sessionIdsByDate as $date => $scheduleIds) {
                if (! $placementStart || $date >= $placementStart) {
                    $scheduledMeetings += count($scheduleIds);
                }
            }

            $rekap[] = [
                'siswa' => $placement->siswa,
                'months' => $studentMonths,
                'totals' => $totals,
                'percentage' => $scheduledMeetings > 0
                    ? round(($totals['hadir'] / $scheduledMeetings) * 100, 1)
                    : null,
                'scheduled_meetings' => $scheduledMeetings,
            ];
        }

        return [
            'tahunAjaranAktif' => $activeYear,
            'semester' => $semester,
            'semesterLabel' => $semesterOptions[$semester] ?? 'Semester',
            'semesterOptions' => $semesterOptions,
            'semesterYear' => $semesterYear,
            'kelasDiampu' => $kelasDiampu,
            'kelasList' => $kelasList,
            'mapels' => $mapels,
            'kelasId' => $kelasId,
            'mapelId' => $mapelId,
            'selected' => $selected,
            'months' => $months,
            'penempatan' => $penempatan,
            'rekap' => $rekap,
            'siswaCount' => $paginate && $placementQuery ? $penempatan->total() : $penempatan->count(),
            'search' => $search,
            'filterCriteria' => [
                ['name' => 'search', 'label' => 'Pencarian', 'value' => $search],
                [
                    'name' => 'kelas_id',
                    'label' => 'Kelas',
                    'value' => $kelasId,
                    'display' => $selected?->kelas?->nama_kelas_label ?? '-',
                ],
                [
                    'name' => 'mapel_id',
                    'label' => 'Mapel',
                    'value' => $mapelId,
                    'display' => $selected?->mapel?->nama_mapel ?? '-',
                ],
                [
                    'name' => 'semester',
                    'label' => 'Semester',
                    'value' => $semester,
                    'display' => $semesterOptions[$semester] ?? '-',
                ],
            ],
        ];
    }

    private function academicPeriods(TahunAjaran $activeYear)
    {
        return TahunAjaran::query()
            ->where('tahun', $activeYear->tahun)
            ->whereIn('status', ['aktif', 'selesai'])
            ->get(['id', 'tahun', 'semester', 'status']);
    }

    private function normalizeSemester(string $semester): ?string
    {
        $semester = mb_strtolower(trim($semester));
        if (str_contains($semester, 'ganjil')) {
            return 'ganjil';
        }
        if (str_contains($semester, 'genap')) {
            return 'genap';
        }

        return null;
    }
}
