<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware([EnsureRole::class . ':admin'])  or  ':admin,officer'
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active || ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Staf ikut terkunci saat admin menonaktifkan EO-nya.
        if ($user->isEoStaff() && ! User::whereKey($user->eo_id)->where('is_active', true)->exists()) {
            abort(403, 'Akun Event Organizer sedang dinonaktifkan.');
        }

        return $next($request);
    }
}
