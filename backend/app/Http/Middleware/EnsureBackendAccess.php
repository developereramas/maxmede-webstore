<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya user aktif dengan role admin/staff yang boleh masuk backend.
 * Pemakaian: middleware('backend') atau middleware('backend:admin') untuk admin saja.
 */
class EnsureBackendAccess
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessBackend()) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('admin.login')->withErrors(['email' => 'Akun Anda tidak memiliki akses backend.']);
        }

        if ($role && $user->role !== $role) {
            abort(403, 'Halaman ini hanya untuk '.$role.'.');
        }

        return $next($request);
    }
}
