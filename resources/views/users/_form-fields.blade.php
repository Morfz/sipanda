@php
    $editing = isset($user);
    $currentRole = $editing ? $user->roles->first()?->name : null;
@endphp

<div>
    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">
        Nama Lengkap Petugas <span class="text-rose-500">*</span>
    </label>
    <input id="name" type="text" name="name" value="{{ old('name', $editing ? $user->name : '') }}" required autofocus
           @unless($editing) placeholder="Contoh: Budi Santoso, S.H." @endunless
           class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('name') border-rose-500 @enderror">
    <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
</div>

<div>
    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
        Alamat Email Petugas <span class="text-rose-500">*</span>
    </label>
    <input id="email" type="email" name="email" value="{{ old('email', $editing ? $user->email : '') }}" required
           @unless($editing) placeholder="nama@sipanda.local" @endunless
           class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('email') border-rose-500 @enderror">
    <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="username" class="block text-sm font-semibold text-slate-700 mb-1">
            Nama Pengguna (Username)
        </label>
        <input id="username" type="text" name="username" value="{{ old('username', $editing ? $user->username : '') }}"
               @unless($editing) placeholder="budi_p2u" @endunless
               class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('username') border-rose-500 @enderror">
        <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
    </div>

    <div>
        <label for="nip" class="block text-sm font-semibold text-slate-700 mb-1">
            NIP Petugas (Opsional)
        </label>
        <input id="nip" type="text" name="nip" value="{{ old('nip', $editing ? $user->nip : '') }}"
               @unless($editing) placeholder="199001012015011001" @endunless
               class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('nip') border-rose-500 @enderror">
        <x-input-error :messages="$errors->get('nip')" class="mt-1.5" />
    </div>
</div>

<div>
    <label for="role" class="block text-sm font-semibold text-slate-700 mb-1">
        Wewenang Peran (Role) <span class="text-rose-500">*</span>
    </label>
    <select id="role" name="role" required
            class="w-full text-sm rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 transition shadow-sm @error('role') border-rose-500 @enderror">
        @unless($editing)
            <option value="">-- Pilih Peran Petugas --</option>
        @endunless
        @foreach ($roles as $roleOption)
            <option value="{{ $roleOption->value }}" {{ old('role', $currentRole) === $roleOption->value ? 'selected' : '' }}>
                {{ $roleOption->label() }} ({{ $roleOption->value }})
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
</div>
