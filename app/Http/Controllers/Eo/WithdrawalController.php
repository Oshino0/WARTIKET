<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Services\WithdrawalService;
use App\Support\Money;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function store(Request $request, WithdrawalService $withdrawals)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'beneficiary_account' => ['required', 'string', 'regex:/\A[0-9]{4,32}\z/'],
            'beneficiary_bank' => ['required', 'string', 'regex:/\A[a-zA-Z0-9_]{2,30}\z/'],
        ]);

        $withdrawal = $withdrawals->request($request->user(), $data);

        return back()->with('status', 'Permintaan withdraw sebesar '.Money::rp($withdrawal->amount).' berhasil diajukan dan menunggu persetujuan admin.');
    }
}
