<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\Statement;
use App\Services\StatementExport;
use App\Support\PerPage;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Statement::query($request);

        return view('admin.payments.index', [
            'summary' => Statement::summary($query, true),
            'payments' => $query->paginate(PerPage::from($request))->withQueryString(),
            'eos' => User::where('role', User::ROLE_EO)->orderBy('organization_name')->get(['id', 'name', 'organization_name']),
        ]);
    }

    public function export(Request $request)
    {
        return $request->query('tab') === 'withdrawals'
            ? StatementExport::withdrawals(Withdrawal::with('eo')->latest('id'), true)
            : StatementExport::statement(Statement::query($request), true);
    }
}
