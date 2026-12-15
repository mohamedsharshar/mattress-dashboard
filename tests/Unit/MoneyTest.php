<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_avoids_float_precision_bugs(): void
    {
        $a = Money::of('0.10');
        $b = Money::of('0.20');

        $this->assertSame('0.30', $a->add($b)->toDecimal());
        $this->assertSame('199.99', Money::of(199.99)->toDecimal());
        $this->assertSame('100.01', Money::of('100.005')->toDecimal());
    }

    public function test_weighted_average_cost_is_accurate(): void
    {
        $avg = Money::weightedAverage(
            oldQty: 2,
            oldAverage: Money::of('1000.00'),
            addedQty: 1,
            unitCost: Money::of('1300.00'),
            newQty: 3,
        );

        $this->assertSame('1100.00', $avg->toDecimal());
    }

    public function test_divide_by_zero_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of('100.00')->divide(0);
    }
}
