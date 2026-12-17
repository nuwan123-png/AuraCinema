<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_rupees_convert_to_cents_without_float_errors(): void
    {
        $this->assertSame(25000, Money::toCents(250));
        $this->assertSame(1999, Money::toCents('19.99'));
        $this->assertSame(1010, Money::toCents(10.10));
        $this->assertSame(1, Money::toCents(0.01));
    }

    public function test_cents_format_for_people(): void
    {
        $this->assertSame('Rs. 250', Money::format(25000));
        $this->assertSame('Rs. 250.50', Money::format(25050));
        $this->assertSame('Rs. 4,500', Money::format(450000));
        $this->assertSame('Rs. 0.05', Money::format(5));
        $this->assertSame('USD 3', Money::format(300, 'usd'));
    }

    public function test_whole_units_for_old_app_builds(): void
    {
        $this->assertSame(500, Money::wholeUnits(50000));
        $this->assertSame(251, Money::wholeUnits(25050));
    }
}
