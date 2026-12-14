<?php

declare(strict_types=1);

use App\Services\DeliveryService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class DeliveryScheduleTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string, 2: bool}>
     */
    public static function cases(): iterable
    {
        $base = ['status' => 'active', 'start_date' => '2026-01-10', 'end_date' => null];

        yield 'daily on start' => [$base + ['frequency' => 'daily'], '2026-01-10', true];
        yield 'daily before start' => [$base + ['frequency' => 'daily'], '2026-01-09', false];
        yield 'paused' => [['status' => 'paused'] + $base + ['frequency' => 'daily'], '2026-01-12', false];
        yield 'after end' => [['end_date' => '2026-01-20'] + $base + ['frequency' => 'daily'], '2026-01-21', false];
        yield 'on end' => [['end_date' => '2026-01-20'] + $base + ['frequency' => 'daily'], '2026-01-20', true];
        yield 'alternate even' => [$base + ['frequency' => 'alternate_day'], '2026-01-12', true];
        yield 'alternate odd' => [$base + ['frequency' => 'alternate_day'], '2026-01-13', false];
        yield 'alternate across month' => [$base + ['frequency' => 'alternate_day'], '2026-02-01', true]; // 22 days
        yield 'weekly same weekday' => [$base + ['frequency' => 'weekly'], '2026-01-17', true];
        yield 'weekly other day' => [$base + ['frequency' => 'weekly'], '2026-01-18', false];
        yield 'monthly same day' => [$base + ['frequency' => 'monthly'], '2026-03-10', true];
        yield 'monthly other day' => [$base + ['frequency' => 'monthly'], '2026-03-11', false];
        yield 'monthly 31st in February' => [['start_date' => '2026-01-31'] + $base + ['frequency' => 'monthly'], '2026-02-28', true];
        yield 'monthly 31st in April' => [['start_date' => '2026-01-31'] + $base + ['frequency' => 'monthly'], '2026-04-30', true];
        yield 'unknown frequency' => [$base + ['frequency' => 'hourly'], '2026-01-10', false];
    }

    /**
     * @param array<string, mixed> $sub
     */
    #[DataProvider('cases')]
    public function testIsDue(array $sub, string $date, bool $expected): void
    {
        $this->assertSame($expected, DeliveryService::isDue($sub, $date));
    }
}
