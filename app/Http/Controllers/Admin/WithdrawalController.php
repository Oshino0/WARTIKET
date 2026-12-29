<?php

namespace App\Http\Controllers\Admin;

use App\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalController extends Controller
{
    public function index()
    {
        $withdrawals = Withdrawal::with(['eo', 'payments.order'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate(PerPage::from(request()))->withQueryString();

        return view('admin.withdrawals.index', compact('withdrawals'));
    }

    public function approve(Request $request, Withdrawal $withdrawal)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);

        $this->transition($request, $withdrawal, Withdrawal::PENDING, Withdrawal::APPROVED, 'eo.withdrawal_approved', [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        return back()->with('status', 'Withdraw disetujui. Lakukan transfer manual sebelum menandainya selesai.');
    }

    public function reject(Request $request, Withdrawal $withdrawal)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:1000']]);

        $this->transition($request, $withdrawal, [Withdrawal::PENDING, Withdrawal::APPROVED, Withdrawal::LEGACY_PENDING], Withdrawal::REJECTED, 'eo.withdrawal_rejected', [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_note' => $data['admin_note'],
        ]);

        return back()->with('status', 'Permintaan withdraw ditolak dan saldo tersedia kembali untuk EO.');
    }

    public function complete(Request $request, Withdrawal $withdrawal)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);

        $this->transition($request, $withdrawal, [Withdrawal::APPROVED, Withdrawal::LEGACY_PENDING], Withdrawal::COMPLETED, 'eo.withdrawal_completed', [
            'paid_at' => now(),
            'admin_note' => $data['admin_note'] ?? $withdrawal->admin_note,
        ]);

        return back()->with('status', 'Withdraw ditandai selesai.');
    }

    private function transition(Request $request, Withdrawal $withdrawal, string|array $from, string $to, string $action, array $changes): void
    {
        DB::transaction(function () use ($withdrawal, $from, $to, $action, $changes) {
            User::query()->whereKey($withdrawal->eo_id)->lockForUpdate()->firstOrFail();
            $locked = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, (array) $from, true)) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Status withdraw sudah berubah. Muat ulang halaman lalu periksa kembali.',
                ]);
            }

            // Refund setelah pengajuan bisa membuat saldo tidak cukup lagi.
            if ($to === Withdrawal::APPROVED && ! app(WithdrawalService::class)->covered($locked->eo_id)) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'Saldo EO tidak lagi mencukupi (ada refund atau pembayaran ditinjau). Tolak permintaan ini agar EO mengajukan ulang.',
                ]);
            }

            $locked->update($changes + ['status' => $to]);
            AuditLog::record($action, $locked, [
                'eo_id' => $locked->eo_id,
                'amount' => $locked->amount,
                'payment_count' => $locked->payments()->count(),
                'status' => $to,
            ]);
        });
    }
}
