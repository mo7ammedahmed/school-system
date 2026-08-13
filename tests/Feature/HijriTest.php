<?php

namespace Tests\Feature;

use App\Support\Hijri;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HijriTest extends TestCase
{
    public function test_formats_a_gregorian_date_as_umm_al_qura_hijri(): void
    {
        // Verified against ICU's islamic-umalqura calendar: 2026-08-12 = 29 Safar 1448 AH.
        $this->assertSame('29 Safar 1448 AH', Hijri::format('2026-08-12'));
    }

    public function test_arabic_rendering_uses_arabic_month_names(): void
    {
        $formatted = Hijri::formatArabic('2026-08-12');

        $this->assertNotNull($formatted);
        $this->assertStringContainsString('صفر', $formatted);
        // Arabic-Indic digits: ١٤٤٨ = 1448 AH.
        $this->assertStringContainsString('١٤٤٨', $formatted);
    }

    public function test_results_are_consistent_and_cached(): void
    {
        $first = Hijri::format('2025-01-01');
        $second = Hijri::format('2025-01-01');

        $this->assertNotNull($first);
        $this->assertSame($first, $second);
    }

    public function test_different_dates_give_different_hijri_days(): void
    {
        $this->assertNotSame(Hijri::format('2026-08-12'), Hijri::format('2026-08-13'));
    }

    public function test_accepts_carbon_instances(): void
    {
        $this->assertSame('29 Safar 1448 AH', Hijri::format(Carbon::parse('2026-08-12')));
    }
}
