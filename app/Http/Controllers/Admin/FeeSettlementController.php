<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Http\Request;

class FeeSettlementController extends Controller
{
    public function store(Request $request, User $eoAccount, FeeService $fees)
    {
        abort_unless($eoAccount->isEo(), 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $fees->settle($eoAccount->id, (float) $data['amount'], $request->user()->id, $data['note'] ?? null);

        return back()->with('status', 'Fee OTS ditandai lunas.');
    }
}
