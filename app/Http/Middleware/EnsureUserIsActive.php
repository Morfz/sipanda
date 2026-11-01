<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Pastikan akun pengguna yang sedang login berstatus aktif dan tidak diarsipkan.
     * Bila user is_active = false atau terarsip (deleted_at != null):
     * logout, invalidasi sesi, dan redirect ke login dengan pesan "Akun Anda dinonaktifkan".
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $authUser = $request->user();
            // Ambil data terbaru dari basis data termasuk bila akun diarsipkan (soft deleted)
            $user = \App\Models\User::withTrashed()->find($authUser->getAuthIdentifier());

            if (! $user || ! $user->is_active || $user->trashed()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('status', 'Akun Anda dinonaktifkan.')
                    ->withErrors(['login' => 'Akun Anda dinonaktifkan.']);
            }
        }

        return $next($request);
    }
}
