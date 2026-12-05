<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class NationalHolidayCalendar
{
    private const SOURCE_URL = 'https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json';

    private const SOURCE_NAME = 'guangrei-api-hari-libur';

    public function syncYears(array $years): int
    {
        $years = array_values(array_unique(array_map('intval', $years)));
        if ($years === []) {
            throw new \InvalidArgumentException('Setidaknya satu tahun harus dipilih untuk sinkronisasi kalender.');
        }

        $response = Http::acceptJson()
            ->timeout(20)
            ->get(self::SOURCE_URL);
        $response->throw();

        $calendar = $response->json();
        if (! is_array($calendar) || array_is_list($calendar)) {
            throw new UnexpectedValueException('Format kalender hari libur dari sumber tidak valid.');
        }

        $syncedAt = now();
        $recordsByYear = [];

        foreach ($calendar as $date => $details) {
            if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }

            $year = (int) substr($date, 0, 4);
            if (! in_array($year, $years, true) || ! is_array($details) || ($details['holiday'] ?? false) !== true) {
                continue;
            }

            $name = $details['summary'] ?? null;
            $name = is_array($name) ? implode(', ', $name) : $name;
            if (! is_string($name) || trim($name) === '') {
                continue;
            }

            $recordsByYear[$year][] = [
                'holiday_date' => $date,
                'name' => trim($name),
                'source' => self::SOURCE_NAME,
                'synced_at' => $syncedAt,
                'created_at' => $syncedAt,
                'updated_at' => $syncedAt,
            ];
        }

        foreach ($years as $year) {
            if (empty($recordsByYear[$year])) {
                throw new UnexpectedValueException("Sumber kalender tidak memberikan hari libur untuk tahun {$year}; data tersimpan tidak diubah.");
            }
        }

        return DB::transaction(function () use ($years, $recordsByYear) {
            $count = 0;
            foreach ($years as $year) {
                DB::table('national_holidays')
                    ->whereYear('holiday_date', $year)
                    ->delete();

                $records = $recordsByYear[$year];
                DB::table('national_holidays')->insert($records);
                $count += count($records);
            }

            return $count;
        });
    }

    public function holidaysForMonth(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return DB::table('national_holidays')
            ->whereBetween('holiday_date', [$start, $end])
            ->orderBy('holiday_date')
            ->get(['holiday_date', 'name'])
            ->mapWithKeys(fn ($holiday) => [
                Carbon::parse($holiday->holiday_date)->day => $holiday->name,
            ])
            ->all();
    }
}
