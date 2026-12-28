<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Product;
use App\Models\Withdrawal;
use App\Services\Statement;
use App\Services\StatementExport;
use App\Services\WithdrawalService;
use App\Support\PerPage;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use OwnsRecords;

    public function index(Request $request, WithdrawalService $withdrawalService)
    {
        $eoId = $this->eoId();
        $tab = $request->query('tab') === 'withdrawals' ? 'withdrawals' : 'statement';

        $data = [
            'tab' => $tab,
            'available' => $withdrawalService->quote($eoId)['amount'],
        ];

        if ($tab === 'statement') {
            $query = Statement::query($request, $eoId);
            $data['summary'] = Statement::summary($query, false);
            $data['payments'] = $query->paginate(PerPage::from($request))->withQueryString();
            $data['products'] = Product::ownedBy($eoId)->orderBy('name')->get(['id', 'name']);
        } else {
            $data['withdrawals'] = Withdrawal::where('eo_id', $eoId)->latest('id')
                ->paginate(PerPage::from($request))->withQueryString();
        }

        return view('eo.payments.index', $data);
    }

    public function export(Request $request)
    {
        $eoId = $this->eoId();

        return $request->query('tab') === 'withdrawals'
            ? StatementExport::withdrawals(Withdrawal::where('eo_id', $eoId)->latest('id'), false)
            : StatementExport::statement(Statement::query($request, $eoId), false);
    }
}
