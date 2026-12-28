<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeSettlement;
use App\Models\Payment;
use App\Models\TicketType;
use App\Models\User;
use App\Services\EoReport;
use App\Services\FeeService;
use App\Services\RevenueReport;
use App\Services\Statement;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.dashboard', [
            'chart' => Statement::chart(Statement::summary(Statement::query($request), true)['days'], $request->query('from'), $request->query('to')),
            'totals' => RevenueReport::totals(null, $request->query('from'), $request->query('to')),
            'sold' => TicketType::withTrashed()->sum('sold'),
            'withdrawn' => EoReport::paidOut(),
            'unpaid' => $unpaid = FeeService::unpaid(),
            'eos' => User::whereIn('id', array_keys($unpaid))->get()->keyBy('id'),
            'settlements' => FeeSettlement::with('eo')->latest('id')->limit(10)->get(),
            'review' => Payment::where('needs_review', true)->count(),
        ]);
    }
}
