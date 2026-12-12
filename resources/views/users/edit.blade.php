<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Edit Pengguna: {{ $user->name }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui data identitas dan wewenang peran petugas</p>
            </div>
            <a href="{{ route('users.index') }}" class="inline-flex items-center px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                &larr; Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="max-w-2xl bg-white border border-slate-200/80 rounded-2xl shadow-sm p-6 sm:p-8">
        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('users._form-fields', ['user' => $user])

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" class="py-2.5 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('users.index') }}" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
