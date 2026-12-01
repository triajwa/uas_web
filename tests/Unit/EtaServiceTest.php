<?php

namespace Tests\Unit;

use App\Models\SystemSetting;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_on_schedule_shipment_is_not_delayed(): void
    {
        $service = app(EtaService::class);
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-20 10:00:00');

        $result = $service->evaluate($expected, $estimated);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame(0.0, $result['delay_hours']);
        $this->assertNull($result['delay_severity']);
    }

    public function test_delay_within_threshold_is_not_flagged_delayed_but_records_variance(): void
    {
        SystemSetting::setValue('delay_threshold_hours', '12');
        $service = app(EtaService::class);

        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-20 17:00:00'); // +5h (< 12h)

        $result = $service->evaluate($expected, $estimated);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame(5.0, $result['delay_hours']);
        $this->assertSame('LOW', $result['delay_severity']);
    }

    public function test_delay_exceeding_threshold_flags_delayed_with_correct_severity(): void
    {
        SystemSetting::setValue('delay_threshold_hours', '12');
        $service = app(EtaService::class);

        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimatedMedium = Carbon::parse('2026-11-21 04:00:00'); // +16h (MEDIUM)
        $estimatedHigh = Carbon::parse('2026-11-22 00:00:00');   // +36h (HIGH)

        $resMedium = $service->evaluate($expected, $estimatedMedium);
        $this->assertTrue($resMedium['is_delayed']);
        $this->assertSame(16.0, $resMedium['delay_hours']);
        $this->assertSame('MEDIUM', $resMedium['delay_severity']);

        $resHigh = $service->evaluate($expected, $estimatedHigh);
        $this->assertTrue($resHigh['is_delayed']);
        $this->assertSame(36.0, $resHigh['delay_hours']);
        $this->assertSame('HIGH', $resHigh['delay_severity']);
    }
}
