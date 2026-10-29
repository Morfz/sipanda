<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Pengaturan Profil & Keamanan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola informasi akun dan pembaruan kata sandi</p>
        </div>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        <!-- Informasi Profil -->
        <div class="p-6 sm:p-8 bg-white border border-slate-200/80 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <!-- Perbarui Kata Sandi -->
        <div class="p-6 sm:p-8 bg-white border border-slate-200/80 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <!-- Hapus Akun (Hanya ditampilkan bila diizinkan) -->
        <div class="p-6 sm:p-8 bg-white border border-slate-200/80 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
