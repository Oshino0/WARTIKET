<?php

namespace App\Http\Controllers\Admin;

use App\Support\PerPage;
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
            'accounts' => User::where('role', User::ROLE_EO)->withCount(['staff'])->latest('id')->paginate(PerPage::from(request()))->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.eo-accounts.form', ['eo' => new User(['is_active' => true, 'platform_fee_rate' => 0, 'platform_fee_rate_ots' => 0])]);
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

    private function validated(Request $request, ?User $eo): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', new \App\Rules\PersonName],
            'organization_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($eo?->id)],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\Phone::rule()],
            'password' => [$eo ? 'nullable' : 'required', 'string', 'min:8'],
            'platform_fee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'platform_fee_rate_ots' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        // EO baru tanpa fee OTS mengikuti fee online, supaya tidak diam-diam 0%.
        $data['platform_fee_rate_ots'] ??= $eo ? $eo->platform_fee_rate_ots : $data['platform_fee_rate'];
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
