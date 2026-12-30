<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Own login details for back-office users: name, phone, email and password. */
class AccountController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('account.edit', [
            'user' => $user,
            'layout' => $user->isAdmin() ? 'layouts.admin' : 'layouts.eo',
            'action' => route($user->isAdmin() ? 'admin.account.update' : 'eo.account.update'),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', new \App\Rules\PersonName],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\Phone::rule()],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $emailChanged = strcasecmp($data['email'], $user->email) !== 0;
        $passwordChanged = ! empty($data['password']);

        // Changing how someone logs in needs proof it is really them (a hijacked open session must not be enough).
        if ($emailChanged || $passwordChanged) {
            $request->validate(
                ['current_password' => ['required', 'current_password']],
                ['current_password.required' => 'Masukkan kata sandi saat ini untuk mengubah email atau kata sandi.', 'current_password.current_password' => 'Kata sandi saat ini salah.'],
            );
        }

        $user->name = $data['name'];
        $user->phone = $data['phone'] ?? null;
        $user->email = $data['email'];

        if ($passwordChanged) {
            $user->password = $data['password']; // hashed by the model cast
            $user->setRememberToken(Str::random(60)); // signs out "remember me" sessions elsewhere
        }

        $user->save();
        AuditLog::record('account.updated', $user, ['email_changed' => $emailChanged, 'password_changed' => $passwordChanged]);

        return back()->with('status', 'Akun disimpan.');
    }
}
