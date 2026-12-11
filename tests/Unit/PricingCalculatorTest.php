<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\PricingCalculator;
use PHPUnit\Framework\TestCase;

class PricingCalculatorTest extends TestCase
{
    // The worked example agreed with the client: R1,000 + R500, 10% commission, 5% admin fee, 15% VAT.
    public function test_worked_example_totals(): void
    {
        $calc = PricingCalculator::calculate([
            1 => ['base' => 100000, 'qty' => 1, 'override' => null],
            2 => ['base' => 50000, 'qty' => 1, 'override' => null],
        ], 1000, 500, 1500);

        $this->assertSame(110000, $calc['lines'][1]['unit']);
        $this->assertSame(55000, $calc['lines'][2]['unit']);
        $this->assertSame(165000, $calc['subtotal']);
        $this->assertSame(8250, $calc['admin_fee']);
        $this->assertSame(25988, $calc['vat']);
        $this->assertSame(199238, $calc['total']);
    }

    // An overridden price is used as entered, with no commission on top.
    public function test_override_skips_commission(): void
    {
        $calc = PricingCalculator::calculate([1 => ['base' => 100000, 'qty' => 2, 'override' => 90000]], 2000, 0, 0);

        $this->assertTrue($calc['lines'][1]['overridden']);
        $this->assertSame(90000, $calc['lines'][1]['unit']);
        $this->assertSame(180000, $calc['lines'][1]['total']);
    }

    // There is no cap on commission (a 2000% commission is calculated, not rejected).
    public function test_very_large_commission_is_calculated(): void
    {
        $calc = PricingCalculator::calculate([1 => ['base' => 10000, 'qty' => 1, 'override' => null]], 200000, 0, 0);

        $this->assertSame(210000, $calc['lines'][1]['unit']);
    }

    // Unit price is rounded per unit, then multiplied by the quantity.
    public function test_rounding_is_per_unit(): void
    {
        $calc = PricingCalculator::calculate([1 => ['base' => 1999, 'qty' => 3, 'override' => null]], 1000, 0, 0);

        $this->assertSame(2199, $calc['lines'][1]['unit']);
        $this->assertSame(6597, $calc['lines'][1]['total']);
    }

    // Half a cent rounds up, less than half rounds down.
    public function test_percentage_rounds_half_up(): void
    {
        $this->assertSame(1, Money::pctOf(1, 5000));
        $this->assertSame(0, Money::pctOf(1, 4999));
    }

    // Formatting helpers used on every page.
    public function test_formatting(): void
    {
        $this->assertSame('R 1,992.38', Money::fmt(199238));
        $this->assertSame('12.5%', Money::bpFmt(1250));
        $this->assertSame('15%', Money::bpFmt(1500));
        $this->assertSame(1250, Money::pctToBp('12.5'));
    }
}
