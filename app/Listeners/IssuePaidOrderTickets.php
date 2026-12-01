<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Services\OrderVerificationService;

class IssuePaidOrderTickets
{
    public function __construct(private OrderVerificationService $orders) {}

    public function handle(OrderPaid $event): void
    {
        $this->orders->sendPaidTickets($event->order);
    }
}
