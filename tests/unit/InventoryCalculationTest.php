<?php

declare(strict_types=1);

use App\Libraries\Money;
use App\Services\InventoryService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class InventoryCalculationTest extends CIUnitTestCase
{
    public function testMoneyHelpers(): void
    {
        // 2.5 boxes at 199.99 = 499.975 -> 499.98 (half-up)
        $this->assertSame(49998, Money::extend(Money::toMilli('2.5'), Money::toPaise('199.99')));
        // 18% of 499.98 = 89.9964 -> 90.00
        $this->assertSame(9000, Money::percentOf(49998, Money::toMilli('18')));
        $this->assertSame(-2, Money::divRound(-5, 3));
        $this->assertSame(2, Money::divRound(5, 3));
    }

    public function testCalculatesOrderTotals(): void
    {
        $result = InventoryService::calculateOrder([
            ['product_id' => 1, 'quantity' => '10', 'unit_rate' => '250', 'tax_percent' => '12'],
            ['product_id' => 3, 'quantity' => '2.5', 'unit_rate' => '199.99', 'tax_percent' => '18'],
            ['product_id' => '', 'quantity' => ''], // blank row from the form is ignored
        ]);

        $this->assertCount(2, $result['lines']);
        $this->assertSame(299998, $result['subtotal']);   // 2500.00 + 499.98
        $this->assertSame(39000, $result['tax_total']);   // 300.00 + 90.00
        $this->assertSame(338998, $result['grand_total']);
        $this->assertSame(280000, $result['lines'][0]['line_total']);
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    #[DataProvider('invalidOrders')]
    public function testRejectsInvalidOrders(array $items): void
    {
        $this->expectException(DomainException::class);
        InventoryService::calculateOrder($items);
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>}>
     */
    public static function invalidOrders(): iterable
    {
        yield 'no lines' => [[]];
        yield 'only blank rows' => [[['product_id' => '', 'quantity' => '']]];
        yield 'missing product' => [[['product_id' => '', 'quantity' => '1', 'unit_rate' => '1']]];
        yield 'zero quantity' => [[['product_id' => 1, 'quantity' => '0', 'unit_rate' => '1']]];
        yield 'negative rate' => [[['product_id' => 1, 'quantity' => '1', 'unit_rate' => '-1']]];
        yield 'duplicate product' => [[
            ['product_id' => 1, 'quantity' => '1', 'unit_rate' => '1'],
            ['product_id' => 1, 'quantity' => '2', 'unit_rate' => '1'],
        ]];
    }
}
