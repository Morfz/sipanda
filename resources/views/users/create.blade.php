<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Tambah Pengguna Baru</h1>
                <p class="text-xs text-slate-500 mt-0.5">Daftarkan akun petugas baru untuk sistem SIPANDA</p>
            </div>
            <div>
                <a href="{{ route('users.index') }}" 
                   class="inline-flex items-center px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                    &larr; Kembali ke Daftar
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-2xl bg-white border border-slate-200/80 rounded-2xl shadow-sm p-6 sm:p-8">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-5">
            @csrf

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nama Lengkap Petugas <span class="text-rose-500">*</span>
                </label>
                <input id="name" 
                       type="text" 
                       name="name" 
                       value="{{ old('name') }}" 
                       required 
                       autofocus
                       placeholder="Contoh: Budi Santoso, S.H."
                       class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('name') border-rose-500 @enderror">
                <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
                    Alamat Email Petugas <span class="text-rose-500">*</span>
                </label>
                <input id="email" 
                       type="email" 
                       name="email" 
                       value="{{ old('email') }}" 
                       required 
                       placeholder="nama@sipanda.local"
                       class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('email') border-rose-500 @enderror">
                <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Username -->
                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-700 mb-1">
                        Nama Pengguna (Username)
                    </label>
                    <input id="username" 
                           type="text" 
                           name="username" 
                           value="{{ old('username') }}" 
                           placeholder="budi_p2u"
                           class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('username') border-rose-500 @enderror">
                    <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
                </div>

                <!-- NIP -->
                <div>
                    <label for="nip" class="block text-sm font-semibold text-slate-700 mb-1">
                        NIP Petugas (Opsional)
                    </label>
                    <input id="nip" 
                           type="text" 
                           name="nip" 
                           value="{{ old('nip') }}" 
                           placeholder="199001012015011001"
                           class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('nip') border-rose-500 @enderror">
                    <x-input-error :messages="$errors->get('nip')" class="mt-1.5" />
                </div>
            </div>

            <!-- Peran (Role) -->
            <div>
                <label for="role" class="block text-sm font-semibold text-slate-700 mb-1">
                    Wewenang Peran (Role) <span class="text-rose-500">*</span>
                </label>
                <select id="role" 
                        name="role" 
                        required 
                        class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('role') border-rose-500 @enderror">
                    <option value="">-- Pilih Peran Petugas --</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" {{ old('role') === $roleOption->value ? 'selected' : '' }}>
                            {{ $roleOption->label() }} ({{ $roleOption->value }})
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
            </div>

            <!-- Kata Sandi Awal -->
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                    Kata Sandi Awal <span class="text-rose-500">*</span>
                </label>
                <input id="password" 
                       type="password" 
                       name="password" 
                       required 
                       placeholder="Minimal 8 karakter"
                       class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('password') border-rose-500 @enderror">
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <!-- Wajib Ganti Kata Sandi -->
            <div class="flex items-center pt-1">
                <input id="must_change_password" 
                       type="checkbox" 
                       name="must_change_password" 
                       value="1" 
                       {{ old('must_change_password', '1') ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="must_change_password" class="ms-2.5 text-xs font-semibold text-slate-700">
                    Wajibkan petugas mengganti kata sandi ini saat pertama kali login
                </label>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 flex items-center gap-3">
                <button type="submit" 
                        class="py-2.5 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
                    Simpan Pengguna
                </button>
                <a href="{{ route('users.index') }}" 
                   class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
