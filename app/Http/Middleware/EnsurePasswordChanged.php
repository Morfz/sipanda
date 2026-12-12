<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Pastikan pengguna yang wajib mengganti kata sandi (must_change_password = true)
     * dialihkan ke form ganti kata sandi sebelum dapat mengakses fitur operasional sistem SIPANDA.
     * Rute yang dikecualikan: form profil/ganti sandi, aksi update kata sandi, logout, /up, dan aset.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            if ($request->routeIs('profile.edit', 'profile.update', 'password.update', 'logout') ||
                $request->is('profile*', 'password*', 'logout', 'up', 'livewire/livewire.js*', 'livewire/livewire.min.js*')
            ) {
                return $next($request);
            }

            return redirect()->route('profile.edit')
                ->with('warning', 'Demi keamanan, Anda wajib memperbarui kata sandi sebelum dapat mengakses fitur sistem SIPANDA.');
        }

        return $next($request);
    }
}
