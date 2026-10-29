<section class="space-y-6">
    <header>
        <h2 class="text-base font-bold text-slate-900">
            Hapus Akun Pengguna
        </h2>

        <p class="mt-1 text-xs text-slate-500">
            Setelah akun dihapus, seluruh sumber daya dan data terkait akan dihapus secara permanen. Pastikan Anda telah mengunduh data penting sebelum menghapus akun.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-xl py-2.5 px-4 text-xs font-semibold"
    >{{ __('Hapus Akun Ini') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-slate-900">
                Konfirmasi Penghapusan Akun
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Apakah Anda yakin ingin menghapus akun ini secara permanen? Silakan masukkan kata sandi Anda untuk memverifikasi tindakan ini.
            </p>

            <div class="mt-6">
                <label for="password" class="sr-only">Kata Sandi</label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-100 transition shadow-sm"
                    placeholder="Masukkan kata sandi untuk konfirmasi"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')" class="rounded-xl">
                    {{ __('Batal') }}
                </x-secondary-button>

                <x-danger-button class="rounded-xl">
                    {{ __('Ya, Hapus Akun') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
