<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\EoReport;
use App\Services\FeeService;
use App\Services\RevenueReport;
use App\Services\Statement;
use App\Services\WithdrawalService;
use App\Models\Order;
use App\Models\Product;
use App\Models\TicketType;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $eoId = $user->ownerEoId();

        // Field staff only get the operations hub, never financial figures.
        if ($user->isEoStaff()) {
            return view('eo.dashboard', ['stats' => null]);
        }

        $typeIds = TicketType::withTrashed()->whereHas('product', fn ($q) => $q->withTrashed()->ownedBy($eoId));
        $quote = app(WithdrawalService::class)->quote($eoId);

        return view('eo.dashboard', [
            'stats' => true,
            'chart' => Statement::chart(Statement::summary(Statement::query(request(), $eoId), false)['days'], request()->query('from'), request()->query('to')),
            'totals' => RevenueReport::totals($eoId, request()->query('from'), request()->query('to')),
            'sold' => $typeIds->sum('sold'),
            'withdrawn' => EoReport::paidOut($eoId),
            'available' => $quote['amount'],
            'withdrawals' => Withdrawal::where('eo_id', $eoId)->latest('id')->limit(10)->get(),
            'unpaidFee' => FeeService::unpaid($eoId)[$eoId] ?? 0,
        ]);
    }
}
