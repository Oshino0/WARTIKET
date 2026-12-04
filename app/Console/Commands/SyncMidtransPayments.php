<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Command;

class SyncMidtransPayments extends Command
{
    protected $signature = 'midtrans:sync {--days=3 : Only payments created within this many days}';

    protected $description = 'Ask Midtrans for the status of open payments and apply it (use when notifications did not arrive)';

    public function handle(PaymentService $payments): int
    {
        $open = Payment::query()
            ->where('provider', 'midtrans')
            ->whereIn('status', [Payment::PENDING, Payment::PROCESSING])
            ->whereNotNull('midtrans_order_id')
            ->where('created_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->orderBy('id')
            ->get();

        foreach ($open as $payment) {
            try {
                $this->line($payment->midtrans_order_id . ' => ' . $payments->syncMidtransPayment($payment));
            } catch (\Throwable $e) {
                $this->error($payment->midtrans_order_id . ' => ' . $e->getMessage());
            }
        }

        $this->info('Checked ' . $open->count() . ' open payment(s).');

        return self::SUCCESS;
    }
}
