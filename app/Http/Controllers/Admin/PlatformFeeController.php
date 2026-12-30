<?php

namespace App\Http\Controllers\Admin;

use App\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Persentase fee platform tiap EO, dipisah antara penjualan online dan OTS. */
class PlatformFeeController extends Controller
{
    public function edit()
    {
        return view('admin.fees.edit', [
            'serviceFee' => (float) Setting::get('admin_fee', 0),
            'eos' => User::where('role', User::ROLE_EO)->orderBy('organization_name')->paginate(PerPage::from(request()))->withQueryString(),
        ]);
    }

    public function update(Request $request)
    {
        $rule = ['required', 'numeric', 'min:0', 'max:100'];
        $data = $request->validate([
            'admin_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'fees' => ['sometimes', 'array'],
            'fees.*.online' => $rule,
            'fees.*.ots' => $rule,
        ]);

        DB::transaction(function () use ($data) {
            if (isset($data['admin_fee']) && (float) $data['admin_fee'] !== (float) Setting::get('admin_fee', 0)) {
                Setting::put('admin_fee', (string) $data['admin_fee']);
                AuditLog::record('setting.admin_fee_updated', null, ['admin_fee' => (int) $data['admin_fee']]);
            }

            foreach (User::where('role', User::ROLE_EO)->whereKey(array_keys($data['fees'] ?? []))->get() as $eo) {
                $fee = $data['fees'][$eo->id];
                $eo->fill(['platform_fee_rate' => round($fee['online'], 2), 'platform_fee_rate_ots' => round($fee['ots'], 2)]);
                if ($eo->isDirty()) {
                    $eo->save();
                    AuditLog::record('eo.fee_rate_updated', $eo, ['online' => $fee['online'], 'ots' => $fee['ots']]);
                }
            }
        });

        return redirect()->route('admin.fees.edit')->with('status', 'Fee platform disimpan. Berlaku untuk transaksi baru.');
    }
}
