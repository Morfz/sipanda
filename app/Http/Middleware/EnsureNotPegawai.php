<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotPegawai
{
    /**
     * Pastikan pengguna yang sedang login bukan akun dengan peran Pegawai.
     * Pada MVP SPION, pegawai hanya merupakan data operasional dan tidak memiliki akses akun.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->hasRole(UserRole::PEGAWAI->value)) {
            abort(403, 'Akun dengan peran Pegawai tidak diizinkan mengakses halaman apa pun pada sistem SPION MVP.');
        }

        return $next($request);
    }
}
