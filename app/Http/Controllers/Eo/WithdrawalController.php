<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function store(Request $request, Payment $payment, WithdrawalService $withdrawals)
    {
        $data = $request->validate([
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'beneficiary_account' => ['required', 'string', 'regex:/\A[0-9]{4,32}\z/'],
            'beneficiary_bank' => ['required', 'string', 'regex:/\A[a-zA-Z0-9_]{2,30}\z/'],
        ]);

        $withdrawal = $withdrawals->request($request->user(), $payment, $data);

        return back()->with('status', 'Permintaan withdraw berhasil diajukan dan menunggu persetujuan admin.');
    }
}
