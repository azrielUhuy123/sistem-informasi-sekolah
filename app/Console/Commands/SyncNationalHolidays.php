<?php

namespace App\Console\Commands;

use App\Models\TahunAjaran;
use App\Services\NationalHolidayCalendar;
use Illuminate\Console\Command;

class SyncNationalHolidays extends Command
{
    protected $signature = 'calendar:sync-national-holidays {years?* : Calendar years to sync}';

    protected $description = 'Synchronize Indonesian national holidays into the local calendar cache';

    public function handle(NationalHolidayCalendar $calendar): int
    {
        $years = array_map('intval', $this->argument('years'));

        if ($years === []) {
            $academicYear = TahunAjaran::current()?->tahun;
            if (is_string($academicYear) && preg_match('/^(\d{4})\/(\d{4})$/', $academicYear, $parts)) {
                $years = [(int) $parts[1], (int) $parts[2]];
            } else {
                $years = [(int) now()->year, (int) now()->addYear()->year];
            }
        }

        $count = $calendar->syncYears($years);
        $this->info("{$count} hari libur disinkronkan untuk tahun " . implode(', ', array_unique($years)) . '.');

        return self::SUCCESS;
    }
}
