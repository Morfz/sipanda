<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-xl font-bold text-slate-900 tracking-tight">Masuk ke Sistem SPION</h2>
        <p class="text-xs text-slate-500 mt-1">Sistem Pengawasan Internal Handphone Pegawai</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
                Alamat Email Petugas
            </label>
            <input id="email" 
                   type="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   autofocus 
                   autocomplete="username"
                   placeholder="nama@spion.local"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('email') border-rose-500 focus:border-rose-500 focus:ring-rose-100 @enderror">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-sm font-semibold text-slate-700">
                    Kata Sandi
                </label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 hover:underline transition" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <input id="password" 
                   type="password" 
                   name="password" 
                   required 
                   autocomplete="current-password"
                   placeholder="••••••••••••"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('password') border-rose-500 focus:border-rose-500 focus:ring-rose-100 @enderror">
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <input id="remember_me" 
                   type="checkbox" 
                   name="remember"
                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <label for="remember_me" class="ms-2 text-xs font-medium text-slate-600 select-none">
                Ingat saya di perangkat ini
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button type="submit" 
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-100 transition shadow-md shadow-indigo-200">
                Masuk Sekarang
            </button>
        </div>
    </form>

    <!-- Informasi Akun Bawaan (Demo) -->
    <div class="mt-6 pt-5 border-t border-slate-100">
        <details class="text-xs text-slate-500 group">
            <summary class="cursor-pointer font-semibold text-slate-600 hover:text-indigo-600 transition flex items-center justify-between select-none">
                <span>Daftar Akun Peran (Demo Seeder)</span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform duration-150">&darr;</span>
            </summary>
            <div class="mt-2.5 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5 text-[11px] font-mono">
                <div><strong class="text-slate-700">super_admin:</strong> admin@spion.local</div>
                <div><strong class="text-slate-700">admin_spion:</strong> operator@spion.local</div>
                <div><strong class="text-slate-700">petugas_p2u:</strong> p2u@spion.local</div>
                <div><strong class="text-slate-700">validator:</strong> validator@spion.local</div>
                <div><strong class="text-slate-700">pimpinan:</strong> kalapas@spion.local</div>
                <div><strong class="text-slate-700">pegawai:</strong> pegawai@spion.local</div>
                <div class="text-slate-400 pt-1 italic font-sans">Kata sandi seluruh akun: PasswordSPION2026!</div>
            </div>
        </details>
    </div>
</x-guest-layout>
