<section>
    <header>
        <h2 class="text-base font-bold text-slate-900">
            Informasi Profil Pengguna
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            Perbarui nama lengkap dan alamat email akun petugas SPION.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">
                Nama Lengkap Petugas
            </label>
            <input id="name" 
                   name="name" 
                   type="text" 
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm" 
                   value="{{ old('name', $user->name) }}" 
                   required autofocus autocomplete="name">
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
                Alamat Email Petugas
            </label>
            <input id="email" 
                   name="email" 
                   type="email" 
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm" 
                   value="{{ old('email', $user->email) }}" 
                   required autocomplete="username">
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 text-xs text-amber-700 bg-amber-50 p-3 rounded-lg border border-amber-200">
                    <p>Alamat email Anda belum terverifikasi.</p>
                    <button form="send-verification" class="underline text-indigo-600 font-semibold hover:text-indigo-800 mt-1">
                        Kirim ulang tautan verifikasi email.
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-xs text-emerald-600">
                            Tautan verifikasi baru telah dikirimkan ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" 
                    class="py-2.5 px-5 rounded-xl bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-100 transition shadow-sm">
                Simpan Perubahan
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 2500)"
                   class="text-xs font-semibold text-emerald-600 flex items-center">
                    <svg class="w-4 h-4 me-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Perubahan berhasil disimpan.
                </p>
            @endif
        </div>
    </form>
</section>
