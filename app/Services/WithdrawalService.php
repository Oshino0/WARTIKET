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
    public function quote(int $eoId): array
    {
        $payments = $this->eligiblePayments($eoId)->with('order')->get();
        $eligible = round($payments->sum(fn (Payment $payment) => $this->netOrderAmount($payment->order)), 2);
        $available = max(0, round(EoReport::summary($eoId)['net'] - EoReport::paidOut($eoId), 2));

        return [
            'amount' => min($eligible, $available),
            'payments' => $payments->count(),
        ];
    }

    public function request(User $eo, array $beneficiary): Withdrawal
    {
        return DB::transaction(function () use ($eo, $beneficiary) {
            User::query()->whereKey($eo->id)->lockForUpdate()->firstOrFail();

            abort_unless($eo->isEo(), 403);

            $payments = $this->eligiblePayments($eo->id)
                ->with('order')
                ->orderBy('payments.id')
                ->lockForUpdate()
                ->get();

            if ($payments->isEmpty()) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Belum ada pembayaran Midtrans yang siap ditarik.',
                ]);
            }

            $eligible = round($payments->sum(fn (Payment $payment) => $this->netOrderAmount($payment->order)), 2);
            $available = round(EoReport::summary($eo->id)['net'] - EoReport::paidOut($eo->id), 2);
            $amount = min($eligible, max(0, $available));
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Saldo tersedia tidak mencukupi untuk withdraw ini.',
                ]);
            }

            $withdrawal = Withdrawal::create([
                'eo_id' => $eo->id,
                'user_id' => $eo->id,
                'beneficiary_name' => $beneficiary['beneficiary_name'],
                'beneficiary_account' => $beneficiary['beneficiary_account'],
                'beneficiary_bank' => strtolower($beneficiary['beneficiary_bank']),
                'amount' => $amount,
                'status' => Withdrawal::PENDING,
            ]);
            $withdrawal->payments()->attach($payments->modelKeys());

            AuditLog::record('eo.withdrawal_requested', $withdrawal, [
                'eo_id' => $withdrawal->eo_id,
                'amount' => $withdrawal->amount,
                'payment_count' => $payments->count(),
            ]);

            return $withdrawal;
        });
    }

    private function eligiblePayments(int $eoId)
    {
        return Payment::query()
            ->where('provider', 'midtrans')
            ->where('status', Payment::PAID)
            ->where('needs_review', false)
            ->whereHas('order', fn ($query) => $query->ownedBy($eoId)->whereIn('status', Order::REVENUE_STATUSES))
            ->whereDoesntHave('withdrawals', fn ($query) => $query->whereIn('withdrawals.status', Withdrawal::BALANCE_STATUSES));
    }

    private function netOrderAmount(Order $order): float
    {
        $commission = round((float) $order->subtotal * (float) $order->commission_rate / 100, 2);

        return round((float) $order->subtotal - $commission, 2);
    }
}
