<?php

namespace Tests\Feature;

use App\Services\NationalHolidayCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NationalHolidayCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_only_holidays_for_requested_years(): void
    {
        Http::fake([
            'raw.githubusercontent.com/*' => Http::response([
                '2026-01-01' => ['holiday' => true, 'summary' => ['Tahun Baru']],
                '2026-02-01' => ['holiday' => false, 'summary' => ['Perayaan']],
                '2027-01-01' => ['holiday' => true, 'summary' => ['Tahun Baru']],
                'info' => ['updated' => '20261201'],
            ]),
        ]);

        $count = app(NationalHolidayCalendar::class)->syncYears([2026]);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('national_holidays', [
            'holiday_date' => '2026-01-01',
            'name' => 'Tahun Baru',
        ]);
        $this->assertDatabaseMissing('national_holidays', [
            'holiday_date' => '2026-02-01',
        ]);
        $this->assertDatabaseMissing('national_holidays', [
            'holiday_date' => '2027-01-01',
        ]);
    }

    public function test_failed_sync_keeps_existing_cached_holidays_unchanged(): void
    {
        DB::table('national_holidays')->insert([
            'holiday_date' => '2026-01-01',
            'name' => 'Tahun Baru',
            'source' => 'local-cache',
            'synced_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::fake([
            'raw.githubusercontent.com/*' => Http::response('Unavailable', 503),
        ]);

        try {
            app(NationalHolidayCalendar::class)->syncYears([2026]);
            $this->fail('An unavailable calendar response must be surfaced.');
        } catch (\Illuminate\Http\Client\RequestException) {
            $this->assertDatabaseHas('national_holidays', [
                'holiday_date' => '2026-01-01',
                'name' => 'Tahun Baru',
            ]);
        }
    }
}
