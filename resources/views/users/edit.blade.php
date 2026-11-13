<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Edit Pengguna: {{ $user->name }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui data identitas dan wewenang peran petugas</p>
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
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nama Lengkap Petugas <span class="text-rose-500">*</span>
                </label>
                <input id="name" 
                       type="text" 
                       name="name" 
                       value="{{ old('name', $user->name) }}" 
                       required 
                       autofocus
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
                       value="{{ old('email', $user->email) }}" 
                       required 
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
                           value="{{ old('username', $user->username) }}" 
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
                           value="{{ old('nip', $user->nip) }}" 
                           class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('nip') border-rose-500 @enderror">
                    <x-input-error :messages="$errors->get('nip')" class="mt-1.5" />
                </div>
            </div>

            <!-- Peran (Role) -->
            <div>
                <label for="role" class="block text-sm font-semibold text-slate-700 mb-1">
                    Wewenang Peran (Role) <span class="text-rose-500">*</span>
                </label>
                @php
                    $currentRole = $user->roles->first()?->name;
                @endphp
                <select id="role" 
                        name="role" 
                        required 
                        class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('role') border-rose-500 @enderror">
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" {{ old('role', $currentRole) === $roleOption->value ? 'selected' : '' }}>
                            {{ $roleOption->label() }} ({{ $roleOption->value }})
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 flex items-center gap-3">
                <button type="submit" 
                        class="py-2.5 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('users.index') }}" 
                   class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
