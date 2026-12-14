<?php

declare(strict_types=1);

use App\Services\HealthService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class VaccinationScheduleTest extends CIUnitTestCase
{
    public function testIntervalAddsDays(): void
    {
        $this->assertSame('2026-07-02', HealthService::nextDueDate('2026-01-03', 180));
    }

    public function testIntervalCrossesYear(): void
    {
        $this->assertSame('2027-12-04', HealthService::nextDueDate('2026-12-04', 365));
    }

    public function testLeapYear(): void
    {
        $this->assertSame('2028-03-01', HealthService::nextDueDate('2028-02-28', 2));
    }

    public function testOneOffVaccineHasNoNextDose(): void
    {
        $this->assertNull(HealthService::nextDueDate('2026-12-04', 0));
        $this->assertNull(HealthService::nextDueDate('2026-12-04', -5));
    }
}
