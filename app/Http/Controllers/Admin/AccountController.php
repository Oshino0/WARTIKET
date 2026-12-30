<?php

namespace App\Http\Controllers\Admin;

use App\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Super Admin: create and manage other back-office accounts (admins and gate officers). */
class AccountController extends Controller
{
    private const ROLES = [User::ROLE_ADMIN => 'Super Admin', User::ROLE_OFFICER => 'Petugas'];

    public function index()
    {
        return view('admin.accounts.index', [
            'accounts' => User::whereIn('role', array_keys(self::ROLES))->orderBy('name')->paginate(PerPage::from(request()))->withQueryString(),
            'roles' => self::ROLES,
        ]);
    }

    public function create()
    {
        return view('admin.accounts.form', ['account' => new User(['is_active' => true, 'role' => User::ROLE_ADMIN]), 'roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $account = User::create($this->validated($request, null));
        AuditLog::record('account.created', $account, ['role' => $account->role]);

        return redirect()->route('admin.accounts.index')->with('status', 'Akun dibuat.');
    }

    public function edit(User $account)
    {
        abort_unless(array_key_exists($account->role, self::ROLES), 404);

        return view('admin.accounts.form', ['account' => $account, 'roles' => self::ROLES]);
    }

    public function update(Request $request, User $account)
    {
        abort_unless(array_key_exists($account->role, self::ROLES), 404);
        $data = $this->validated($request, $account);

        // Nobody may lock the platform out: keep yourself active and always keep one active Super Admin.
        if ($account->is($request->user())) {
            $data['role'] = $account->role;
            $data['is_active'] = true;
        }
        $losesAdmin = $account->role === User::ROLE_ADMIN && $account->is_active
            && ($data['role'] !== User::ROLE_ADMIN || ! $data['is_active']);
        if ($losesAdmin && ! User::where('role', User::ROLE_ADMIN)->where('is_active', true)->whereKeyNot($account->id)->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Harus tersisa minimal satu Super Admin aktif.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $account->update($data);
        AuditLog::record('account.updated_by_admin', $account);

        return redirect()->route('admin.accounts.index')->with('status', 'Akun disimpan.');
    }

    private function validated(Request $request, ?User $account): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', new \App\Rules\PersonName],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($account?->id)],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\Phone::rule()],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => [$account ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
