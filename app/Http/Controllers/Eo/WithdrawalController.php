<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function store(Request $request, WithdrawalService $withdrawals)
    {
        $data = $request->validate([
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'beneficiary_account' => ['required', 'string', 'regex:/\A[0-9]{4,32}\z/'],
            'beneficiary_bank' => ['required', 'string', 'regex:/\A[a-zA-Z0-9_]{2,30}\z/'],
        ]);

        $withdrawals->request($request->user(), $data);

        return back()->with('status', 'Permintaan withdraw sebesar saldo yang tersedia berhasil diajukan dan menunggu persetujuan admin.');
    }
}
