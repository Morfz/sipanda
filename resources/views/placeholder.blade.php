<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $title ?? 'Modul SIPANDA' }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle ?? 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin' }}<!-- TODO-KEPANJANGAN: Tambahkan kepanjangan resmi SIPANDA setelah ditentukan klien --></p>
        </div>
    </x-slot>

    <div class="max-w-4xl bg-white border border-slate-200/80 rounded-2xl p-8 shadow-sm text-center">
        <div class="w-14 h-14 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center font-bold text-2xl mx-auto mb-4">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
        </div>
        <h2 class="text-lg font-bold text-slate-900">{{ $title ?? 'Modul SIPANDA' }}</h2>
        <p class="text-sm text-slate-500 mt-2 max-w-md mx-auto">
            Akses rute ini berhasil diverifikasi dengan role <strong>{{ Auth::user()->roles->first()?->name }}</strong>. Fitur operasional modul ini akan diimplementasikan pada sprint terkait berikutnya.
        </p>
        <div class="mt-6">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </div>
</x-app-layout>
