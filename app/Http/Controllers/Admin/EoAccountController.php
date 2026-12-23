<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super Admin: create and manage Event Organizer accounts. */
class EoAccountController extends Controller
{
    public function index()
    {
        return view('admin.eo-accounts.index', [
            'accounts' => User::where('role', User::ROLE_EO)->withCount(['staff'])->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.eo-accounts.form', ['eo' => new User(['is_active' => true, 'commission_rate' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['role'] = User::ROLE_EO;
        $eo = User::create($data);
        AuditLog::record('eo.created', $eo);

        return redirect()->route('admin.eo-accounts.index')->with('status', 'Akun EO dibuat.');
    }

    public function edit(User $eoAccount)
    {
        abort_unless($eoAccount->isEo(), 404);

        return view('admin.eo-accounts.form', ['eo' => $eoAccount]);
    }

    public function update(Request $request, User $eoAccount)
    {
        abort_unless($eoAccount->isEo(), 404);
        $data = $this->validated($request, $eoAccount);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $eoAccount->update($data);
        // Deactivating an EO also locks its field staff out. Never the other way round: saving an
        // active EO must not revive staff the EO has deliberately switched off.
        if (! $eoAccount->is_active) {
            $eoAccount->staff()->update(['is_active' => false]);
        }
        AuditLog::record('eo.updated', $eoAccount);

        return redirect()->route('admin.eo-accounts.index')->with('status', 'Akun EO disimpan.');
    }

    public function storePayout(Request $request, User $eoAccount)
    {
        abort_unless($eoAccount->isEo(), 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $payout = $eoAccount->payouts()->create($data + ['created_by' => $request->user()->id]);
        AuditLog::record('eo.payout_recorded', $payout, ['eo_id' => $eoAccount->id, 'amount' => $payout->amount]);

        return back()->with('status', 'Pencairan dana dicatat.');
    }

    private function validated(Request $request, ?User $eo): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'organization_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($eo?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$eo ? 'nullable' : 'required', 'string', 'min:8'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
