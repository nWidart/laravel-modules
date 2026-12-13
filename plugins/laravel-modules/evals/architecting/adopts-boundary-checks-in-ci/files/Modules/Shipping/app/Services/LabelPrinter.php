<?php

namespace Modules\Shipping\Services;

use Modules\Orders\Models\Order;

class LabelPrinter
{
    public function labelFor(Order $order): string
    {
        return "Order {$order->reference}";
    }
}
