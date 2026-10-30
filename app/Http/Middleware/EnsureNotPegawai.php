<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotPegawai
{
    /**
     * Pastikan pengguna yang sedang login bukan akun dengan peran Pegawai.
     * Pada MVP SPION, pegawai hanya merupakan data operasional dan tidak memiliki akses akun.
     * Jika terdeteksi sesi pegawai pada rute login atau logout, bersihkan sesi secara otomatis.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->hasRole(UserRole::PEGAWAI->value)) {
            // Jika pengguna mengakses rute login atau logout, bersihkan sesi secara otomatis
            if ($request->routeIs('login') || $request->is('login') || $request->routeIs('logout') || $request->is('logout') || $request->routeIs('logout.get')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->isMethod('get') && ($request->routeIs('login') || $request->is('login'))) {
                    return $next($request);
                }

                return redirect()->route('login')->withErrors([
                    'login' => 'Sesi akun pegawai telah diakhiri. Silakan masuk menggunakan akun petugas yang berwenang.',
                ]);
            }

            abort(403, 'Akun dengan peran Pegawai tidak diizinkan mengakses halaman apa pun pada sistem SPION MVP.');
        }

        return $next($request);
    }
}
