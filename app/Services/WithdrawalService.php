<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalService
{
    public function request(User $eo, Payment $requestedPayment, array $beneficiary): Withdrawal
    {
        $withdrawal = DB::transaction(function () use ($eo, $requestedPayment, $beneficiary) {
            User::query()->whereKey($eo->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($requestedPayment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            abort_unless($eo->isEo() && $order->eo_id === $eo->id, 404);

            if (
                $payment->provider !== 'midtrans'
                || $payment->status !== Payment::PAID
                || $payment->needs_review
                || ! in_array($order->status, Order::REVENUE_STATUSES, true)
            ) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Pembayaran ini belum memenuhi syarat untuk withdraw.',
                ]);
            }

            $existing = Withdrawal::query()
                ->where('payment_id', $payment->id)
                ->whereIn('status', Withdrawal::BALANCE_STATUSES)
                ->exists();
            if ($existing) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Pembayaran ini sudah memiliki withdraw yang sedang diproses atau selesai.',
                ]);
            }

            $amount = $this->netOrderAmount($order);
            $available = round(EoReport::summary($eo->id)['net'] - EoReport::paidOut($eo->id), 2);
            if ($amount <= 0 || $amount > $available) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Saldo tersedia tidak mencukupi untuk withdraw ini.',
                ]);
            }

            $withdrawal = Withdrawal::create([
                'eo_id' => $eo->id,
                'user_id' => $eo->id,
                'payment_id' => $payment->id,
                'beneficiary_name' => $beneficiary['beneficiary_name'],
                'beneficiary_account' => $beneficiary['beneficiary_account'],
                'beneficiary_bank' => strtolower($beneficiary['beneficiary_bank']),
                'amount' => $amount,
                'status' => Withdrawal::PENDING,
            ]);
            AuditLog::record('eo.withdrawal_requested', $withdrawal, [
                'eo_id' => $withdrawal->eo_id,
                'payment_id' => $withdrawal->payment_id,
                'amount' => $withdrawal->amount,
            ]);

            return $withdrawal;
        });

        return $withdrawal;
    }

    private function netOrderAmount(Order $order): float
    {
        $commission = round((float) $order->subtotal * (float) $order->commission_rate / 100, 2);

        return round((float) $order->subtotal - $commission, 2);
    }
}
