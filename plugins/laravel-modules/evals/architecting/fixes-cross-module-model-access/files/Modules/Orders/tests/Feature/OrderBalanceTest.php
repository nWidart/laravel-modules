<?php

namespace Modules\Orders\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Billing\Models\Invoice;
use Modules\Orders\Models\Order;
use Modules\Orders\Services\OrderBalance;
use Tests\TestCase;

class OrderBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_outstanding_sums_unpaid_invoices_of_the_order(): void
    {
        $order = Order::create(['reference' => 'A-1', 'total_cents' => 5000]);
        $other = Order::create(['reference' => 'A-2', 'total_cents' => 900]);
        Invoice::create(['order_id' => $order->id, 'amount_cents' => 3000]);
        Invoice::create(['order_id' => $order->id, 'amount_cents' => 2000, 'paid_at' => now()]);
        Invoice::create(['order_id' => $other->id, 'amount_cents' => 900]);

        $balance = app(OrderBalance::class);

        $this->assertSame(3000, $balance->outstanding($order));
        $this->assertFalse($balance->isSettled($order));
    }

    public function test_an_order_without_unpaid_invoices_is_settled(): void
    {
        $order = Order::create(['reference' => 'B-1', 'total_cents' => 1000]);
        Invoice::create(['order_id' => $order->id, 'amount_cents' => 1000, 'paid_at' => now()]);

        $this->assertTrue(app(OrderBalance::class)->isSettled($order));
    }
}
