<?php

namespace Modules\Orders\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\Orders\Events\OrderPlaced;

class SendOrderConfirmation
{
    public function handle(OrderPlaced $event): void
    {
        Log::info("Order confirmation for order {$event->orderId} sent to {$event->email}");
    }
}
