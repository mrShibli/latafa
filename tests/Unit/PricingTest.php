<?php

namespace Tests\Unit;

use App\Support\Pricing;
use PHPUnit\Framework\TestCase;

class PricingTest extends TestCase
{
    public function test_selling_price_from_cost_and_margin(): void
    {
        $this->assertSame(105, Pricing::sellingFromCost(100, 5));
        $this->assertSame(110, Pricing::sellingFromCost(100, 10));
        $this->assertNull(Pricing::sellingFromCost(0, 5));
    }

    public function test_margin_from_cost_and_selling(): void
    {
        $this->assertSame(5.0, Pricing::marginFromCost(100, 105));
        $this->assertSame(10.0, Pricing::marginFromCost(100, 110));
        $this->assertNull(Pricing::marginFromCost(0, 110));
    }
}
