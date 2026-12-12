<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Tambah Pengguna Baru</h1>
                <p class="text-xs text-slate-500 mt-0.5">Daftarkan akun petugas baru untuk sistem SIPANDA</p>
            </div>
            <a href="{{ route('users.index') }}" class="inline-flex items-center px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                &larr; Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="max-w-2xl bg-white border border-slate-200/80 rounded-2xl shadow-sm p-6 sm:p-8">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-5">
            @csrf

            @include('users._form-fields')

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                    Kata Sandi Awal <span class="text-rose-500">*</span>
                </label>
                <input id="password" type="password" name="password" required placeholder="Minimal 8 karakter"
                       class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('password') border-rose-500 @enderror">
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <div class="flex items-center pt-1">
                <input id="must_change_password" type="checkbox" name="must_change_password" value="1"
                       {{ old('must_change_password', '1') ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="must_change_password" class="ms-2.5 text-xs font-semibold text-slate-700">
                    Wajibkan petugas mengganti kata sandi ini saat pertama kali login
                </label>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" class="py-2.5 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
                    Simpan Pengguna
                </button>
                <a href="{{ route('users.index') }}" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
