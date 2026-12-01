<?php

namespace App\Events;

use App\Models\Order;

/**
 * Fired after the DB commit when an order is paid.
 */
class OrderPaid
{
    public function __construct(public Order $order)
    {
    }
}
