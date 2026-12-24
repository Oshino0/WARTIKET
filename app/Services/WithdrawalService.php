<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalService
{
    public function quote(int $eoId): array
    {
        $payments = $this->eligiblePayments($eoId)->with('order')->get();
        $eligible = round($payments->sum(fn (Payment $payment) => $this->netOrderAmount($payment->order)), 2);

        return [
            'amount' => $this->available($eoId, $eligible),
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
            $maxAmount = $this->available($eo->id, $eligible);
            $amount = round((float) $beneficiary['amount'], 2);
            if ($amount <= 0 || $amount > $maxAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal withdraw harus lebih dari nol dan tidak boleh melebihi saldo tersedia sebesar '.Money::rp($maxAmount).'.',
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

    /**
     * Money the platform holds for this EO: online net, minus commission owed on sales the EO
     * collected itself (on the spot, upgrades), minus what was already paid out or requested.
     */
    private function available(int $eoId, float $onlineNet): float
    {
        $offlineCommission = EoReport::summary($eoId)['commission']
            - EoReport::summary($eoId, null, null, 'online')['commission'];

        return max(0, round($onlineNet - $offlineCommission - EoReport::paidOut($eoId), 2));
    }

    private function eligiblePayments(int $eoId)
    {
        return Payment::query()
            ->where('provider', 'midtrans')
            ->where('status', Payment::PAID)
            ->where('needs_review', false)
            ->whereHas('order', fn ($query) => $query->ownedBy($eoId)->whereIn('status', Order::REVENUE_STATUSES));
    }

    private function netOrderAmount(Order $order): float
    {
        $commission = round((float) $order->subtotal * (float) $order->commission_rate / 100, 2);

        return round((float) $order->subtotal - $commission, 2);
    }
}
