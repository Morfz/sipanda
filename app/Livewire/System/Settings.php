<?php

namespace App\Livewire\System;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Settings extends Component
{
    public string $institution_name = '';
    public string $institution_address = '';
    public string $institution_phone = '';
    public string $post_name = '';
    public int $max_phones_per_employee = 2;
    public string $kalapas_name = '';
    public string $kalapas_nip = '';
    public string $kakplp_name = '';
    public string $kakplp_nip = '';

    protected function rules(): array
    {
        return [
            'institution_name' => ['required', 'string', 'max:255'],
            'institution_address' => ['required', 'string', 'max:500'],
            'institution_phone' => ['required', 'string', 'max:255'],
            'post_name' => ['required', 'string', 'max:100'],
            'max_phones_per_employee' => ['required', 'integer', 'min:1', 'max:5'],
            'kalapas_name' => ['required', 'string', 'max:255'],
            'kalapas_nip' => ['required', 'string', 'max:30'],
            'kakplp_name' => ['required', 'string', 'max:255'],
            'kakplp_nip' => ['required', 'string', 'max:30'],
        ];
    }

    protected function messages(): array
    {
        return [
            'institution_name.required' => 'Nama resmi instansi wajib diisi.',
            'institution_address.required' => 'Alamat instansi wajib diisi untuk kop surat laporan.',
            'institution_phone.required' => 'Nomor telepon/kontak instansi wajib diisi.',
            'post_name.required' => 'Nama pos penjagaan wajib diisi.',
            'max_phones_per_employee.required' => 'Batas maksimal HP per pegawai wajib diisi.',
            'max_phones_per_employee.min' => 'Batas minimal adalah 1 handphone per pegawai.',
            'max_phones_per_employee.max' => 'Batas maksimal adalah 5 handphone per pegawai.',
            'kalapas_name.required' => 'Nama Kalapas penandatangan laporan wajib diisi.',
            'kalapas_nip.required' => 'NIP Kalapas wajib diisi.',
            'kakplp_name.required' => 'Nama Ka.KPLP pemeriksa laporan wajib diisi.',
            'kakplp_nip.required' => 'NIP Ka.KPLP wajib diisi.',
        ];
    }

    public function mount(): void
    {
        Gate::authorize('manage-system-settings');
        $this->institution_name = Setting::institutionName();
        $this->institution_address = Setting::institutionAddress();
        $this->institution_phone = Setting::institutionPhone();
        $this->post_name = Setting::postName();
        $this->max_phones_per_employee = Setting::maxPhonesPerEmployee();
        $this->kalapas_name = Setting::kalapasName();
        $this->kalapas_nip = Setting::kalapasNip();
        $this->kakplp_name = Setting::kakplpName();
        $this->kakplp_nip = Setting::kakplpNip();
    }

    public function saveSettings(): void
    {
        Gate::authorize('manage-system-settings');
        if (! auth()->user()->hasRole('super_admin')) {
            session()->flash('error', 'Hanya Super Admin yang berwenang mengubah konfigurasi sistem.');
            return;
        }

        $validated = $this->validate();

        Setting::set('institution_name', $validated['institution_name'], 'Nama resmi instansi pemasyarakatan');
        Setting::set('institution_address', $validated['institution_address'], 'Alamat lengkap instansi untuk kop laporan');
        Setting::set('institution_phone', $validated['institution_phone'], 'Nomor kontak instansi');
        Setting::set('post_name', $validated['post_name'], 'Nama pos pemeriksaan');
        Setting::set('max_phones_per_employee', (string) $validated['max_phones_per_employee'], 'Batas maksimal handphone per pegawai');
        Setting::set('kalapas_name', $validated['kalapas_name'], 'Nama Kalapas penandatangan');
        Setting::set('kalapas_nip', $validated['kalapas_nip'], 'NIP Kalapas');
        Setting::set('kakplp_name', $validated['kakplp_name'], 'Nama Ka.KPLP');
        Setting::set('kakplp_nip', $validated['kakplp_nip'], 'NIP Ka.KPLP');

        session()->flash('success', 'Konfigurasi instansi, kop surat, dan batasan HP berhasil disimpan.');
    }

    public function render()
    {
        return view('livewire.system.settings')
            ->layout('layouts.app', [
                'header' => view('components.header-simple', [
                    'title' => 'Pengaturan Instansi & Sistem',
                    'subtitle' => 'Konfigurasi Kop Surat Laporan Resmi, Batasan Handphone, dan Pejabat Penandatangan',
                ]),
            ]);
    }
}
