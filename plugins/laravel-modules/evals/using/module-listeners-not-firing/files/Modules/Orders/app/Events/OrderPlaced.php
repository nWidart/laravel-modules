<?php

namespace Modules\Orders\Events;

use Illuminate\Foundation\Events\Dispatchable;

class OrderPlaced
{
    use Dispatchable;

    public function __construct(public int $orderId, public string $email) {}
}
