<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    /** Roles that sign in through /admin (everyone except customers). */
    private const BACKOFFICE = [User::ROLE_ADMIN, User::ROLE_OFFICER, User::ROLE_EO, User::ROLE_EO_STAFF];

    public function showAdminLogin(Request $request): Response|RedirectResponse
    {
        if ($user = $request->user()) {
            abort_unless(in_array($user->role, self::BACKOFFICE, true), 403);

            return redirect()->to($this->homeFor($user));
        }

        return response()->view('auth.admin-login');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Inactive accounts are refused here (is_active = true is part of the lookup).
        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))
            || ! in_array($request->user()->role, self::BACKOFFICE, true)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Never use "intended" here: a stale URL from earlier browsing (a product page, say) would
        // send the user there instead of their own dashboard.
        $request->session()->forget('url.intended');

        return redirect()->to($this->homeFor($request->user()));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Inactive accounts are refused here (is_active = true is part of the lookup).
        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        if ($request->user()->role !== User::ROLE_CUSTOMER) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Akun pengelola dan Event Organizer masuk lewat halaman /admin.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function homeFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_OFFICER => route('officer.scan.index'),
            User::ROLE_EO, User::ROLE_EO_STAFF => route('eo.dashboard'),
            default => route('home'),
        };
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', new \App\Rules\PersonName],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\Phone::rule()],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Role is never taken from the request: public sign-ups are always customers.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $backoffice = in_array($request->user()?->role, self::BACKOFFICE, true);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($backoffice ? 'admin.login' : 'home');
    }
}
