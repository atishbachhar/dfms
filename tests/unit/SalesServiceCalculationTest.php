<?php

declare(strict_types=1);

use App\Services\SalesService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class SalesServiceCalculationTest extends CIUnitTestCase
{
    public function testMoneyConversionIsExactAndRoundsHalfUp(): void
    {
        $this->assertSame(1234, SalesService::toPaise('12.34'));
        $this->assertSame(1235, SalesService::toPaise('12.345'));
        $this->assertSame(1234, SalesService::toPaise('12.344'));
        $this->assertSame(1200, SalesService::toPaise(12));
        $this->assertSame(10, SalesService::toPaise('.1'));
        $this->assertSame(-550, SalesService::toPaise('-5.5'));
        $this->assertSame(0, SalesService::toPaise(''));
        $this->assertSame(12500, SalesService::toMilli('12.5'));

        $this->assertSame('12.34', SalesService::fromPaise(1234));
        $this->assertSame('0.05', SalesService::fromPaise(5));
        $this->assertSame('-5.50', SalesService::fromPaise(-550));
        $this->assertSame('1.250', SalesService::fromMilli(1250));
    }

    public function testRejectsNonNumericAmounts(): void
    {
        $this->expectException(DomainException::class);
        SalesService::toPaise('12abc');
    }

    public function testCalculatesLinesTaxAndTotals(): void
    {
        $result = SalesService::calculateInvoice([
            // 10.5 L x 52.40 = 550.20, 5% tax = 27.51
            ['description' => 'Cow milk', 'quantity' => '10.5', 'unit_rate' => '52.40', 'tax_percent' => '5'],
            // 3 x 0.10 = 0.30, no tax
            ['description' => 'Bags', 'quantity' => '3', 'unit_rate' => '0.10'],
        ]);

        $this->assertSame(55050, $result['subtotal']);
        $this->assertSame(0, $result['discount_total']);
        $this->assertSame(2751, $result['tax_total']);
        $this->assertSame(57801, $result['grand_total']);
        $this->assertSame(57771, $result['lines'][0]['line_total']);
        $this->assertSame(30, $result['lines'][1]['line_total']);
    }

    public function testTotalsAvoidFloatingPointDrift(): void
    {
        // 0.1 + 0.2 style inputs must sum exactly.
        $items = array_fill(0, 3, ['description' => 'x', 'quantity' => '1', 'unit_rate' => '0.10']);
        $items[] = ['description' => 'y', 'quantity' => '1', 'unit_rate' => '0.20'];

        $this->assertSame(50, SalesService::calculateInvoice($items)['grand_total']);
    }

    public function testDiscountRequiresApprovalAndCannotExceedLine(): void
    {
        $line = ['description' => 'Milk', 'quantity' => '2', 'unit_rate' => '50', 'discount' => '10', 'tax_percent' => '10'];

        $approved = SalesService::calculateInvoice([$line], true);
        // (100 - 10) + 10% = 99.00
        $this->assertSame(1000, $approved['discount_total']);
        $this->assertSame(900, $approved['tax_total']);
        $this->assertSame(9900, $approved['grand_total']);

        try {
            SalesService::calculateInvoice([$line], false);
            $this->fail('Discount without approval must be rejected.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(DomainException::class);
        SalesService::calculateInvoice([['description' => 'Milk', 'quantity' => '1', 'unit_rate' => '5', 'discount' => '6']], true);
    }

    /**
     * @param array<string, mixed> $line
     */
    #[DataProvider('invalidLines')]
    public function testRejectsInvalidLines(array $line): void
    {
        $this->expectException(DomainException::class);
        SalesService::calculateInvoice([$line]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidLines(): iterable
    {
        yield 'zero quantity' => [['description' => 'a', 'quantity' => '0', 'unit_rate' => '1']];
        yield 'negative quantity' => [['description' => 'a', 'quantity' => '-1', 'unit_rate' => '1']];
        yield 'negative rate' => [['description' => 'a', 'quantity' => '1', 'unit_rate' => '-1']];
        yield 'tax over 100' => [['description' => 'a', 'quantity' => '1', 'unit_rate' => '1', 'tax_percent' => '101']];
        yield 'no description' => [['description' => ' ', 'quantity' => '1', 'unit_rate' => '1']];
    }

    public function testRejectsEmptyInvoice(): void
    {
        $this->expectException(DomainException::class);
        SalesService::calculateInvoice([]);
    }
}
