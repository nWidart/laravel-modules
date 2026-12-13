<?php

namespace Modules\Orders\Services;

use Modules\Billing\Models\Invoice;
use Modules\Orders\Models\Order;

class OrderBalance
{
    /**
     * The amount still to pay on an order: the total of its unpaid invoices, in cents.
     */
    public function outstanding(Order $order): int
    {
        return (int) Invoice::query()
            ->where('order_id', $order->id)
            ->whereNull('paid_at')
            ->sum('amount_cents');
    }

    public function isSettled(Order $order): bool
    {
        return $this->outstanding($order) === 0;
    }
}
