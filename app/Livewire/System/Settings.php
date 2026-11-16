<?php

namespace App\Livewire\System;

use App\Models\Setting;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Settings extends Component
{
    // ─── Identitas Instansi ───────────────────────────────────────────────────
    public string $institution_name = '';
    public string $institution_address = '';
    public string $institution_phone = '';
    public string $post_name = '';
    public int $max_phones_per_employee = 2;
    public string $kalapas_name = '';
    public string $kalapas_nip = '';
    public string $kakplp_name = '';
    public string $kakplp_nip = '';

    // ─── Notifikasi WhatsApp ──────────────────────────────────────────────────
    public bool   $whatsapp_enabled       = false;
    public string $whatsapp_node_url      = 'http://127.0.0.1:3721';
    public string $whatsapp_api_key       = '';
    public string $whatsapp_group_id      = '';
    public bool   $whatsapp_notify_scan   = true;
    public bool   $whatsapp_notify_anomaly = true;
    public bool   $whatsapp_notify_daily_recap = true;

    // Status cek koneksi WA (sementara, tidak disimpan)
    public ?array $waStatus = null;
    public string $waTestMessage = '';
    public ?array $waTestResult  = null;
    public ?array $waGroupsResult = null;

    protected function rules(): array
    {
        return [
            'institution_name'          => ['required', 'string', 'max:255'],
            'institution_address'       => ['required', 'string', 'max:500'],
            'institution_phone'         => ['required', 'string', 'max:255'],
            'post_name'                 => ['required', 'string', 'max:100'],
            'max_phones_per_employee'   => ['required', 'integer', 'min:1', 'max:5'],
            'kalapas_name'              => ['required', 'string', 'max:255'],
            'kalapas_nip'               => ['required', 'string', 'max:30'],
            'kakplp_name'               => ['required', 'string', 'max:255'],
            'kakplp_nip'                => ['required', 'string', 'max:30'],

            'whatsapp_enabled'          => ['boolean'],
            'whatsapp_node_url'         => ['required_if:whatsapp_enabled,true', 'nullable', 'string', 'max:255', 'url'],
            'whatsapp_api_key'          => ['nullable', 'string', 'max:255'],
            'whatsapp_group_id'         => ['required_if:whatsapp_enabled,true', 'nullable', 'string', 'max:255'],
            'whatsapp_notify_scan'      => ['boolean'],
            'whatsapp_notify_anomaly'   => ['boolean'],
            'whatsapp_notify_daily_recap' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'institution_name.required'         => 'Nama resmi instansi wajib diisi.',
            'institution_address.required'      => 'Alamat instansi wajib diisi untuk kop surat laporan.',
            'institution_phone.required'        => 'Nomor telepon/kontak instansi wajib diisi.',
            'post_name.required'                => 'Nama pos penjagaan wajib diisi.',
            'max_phones_per_employee.required'  => 'Batas maksimal HP per pegawai wajib diisi.',
            'max_phones_per_employee.min'       => 'Batas minimal adalah 1 handphone per pegawai.',
            'max_phones_per_employee.max'       => 'Batas maksimal adalah 5 handphone per pegawai.',
            'kalapas_name.required'             => 'Nama Kalapas penandatangan laporan wajib diisi.',
            'kalapas_nip.required'              => 'NIP Kalapas wajib diisi.',
            'kakplp_name.required'              => 'Nama Ka.KPLP pemeriksa laporan wajib diisi.',
            'kakplp_nip.required'               => 'NIP Ka.KPLP wajib diisi.',
            'whatsapp_node_url.required_if'     => 'URL service WhatsApp wajib diisi jika notifikasi diaktifkan.',
            'whatsapp_node_url.url'             => 'URL service WhatsApp harus berformat URL yang valid (mis. http://127.0.0.1:3721).',
            'whatsapp_group_id.required_if'     => 'ID grup/nomor WhatsApp tujuan wajib diisi jika notifikasi diaktifkan.',
        ];
    }

    public function mount(): void
    {
        Gate::authorize('manage-system-settings');

        $this->institution_name        = Setting::institutionName();
        $this->institution_address     = Setting::institutionAddress();
        $this->institution_phone       = Setting::institutionPhone();
        $this->post_name               = Setting::postName();
        $this->max_phones_per_employee = Setting::maxPhonesPerEmployee();
        $this->kalapas_name            = Setting::kalapasName();
        $this->kalapas_nip             = Setting::kalapasNip();
        $this->kakplp_name             = Setting::kakplpName();
        $this->kakplp_nip              = Setting::kakplpNip();

        $this->whatsapp_enabled        = Setting::whatsappEnabled();
        $this->whatsapp_node_url       = Setting::whatsappNodeUrl();
        $this->whatsapp_api_key        = Setting::whatsappApiKey();
        $this->whatsapp_group_id       = Setting::whatsappGroupId();
        $this->whatsapp_notify_scan    = Setting::whatsappNotifyScan();
        $this->whatsapp_notify_anomaly = Setting::whatsappNotifyAnomaly();
        $this->whatsapp_notify_daily_recap = Setting::whatsappNotifyDailyRecap();
    }

    public function saveSettings(): void
    {
        Gate::authorize('manage-system-settings');
        if (! auth()->user()->hasRole('super_admin')) {
            session()->flash('error', 'Hanya Super Admin yang berwenang mengubah konfigurasi sistem.');
            return;
        }

        $validated = $this->validate();

        Setting::set('institution_name',        $validated['institution_name'],        'Nama resmi instansi pemasyarakatan');
        Setting::set('institution_address',     $validated['institution_address'],     'Alamat lengkap instansi untuk kop laporan');
        Setting::set('institution_phone',       $validated['institution_phone'],       'Nomor kontak instansi');
        Setting::set('post_name',               $validated['post_name'],               'Nama pos pemeriksaan');
        Setting::set('max_phones_per_employee', (string) $validated['max_phones_per_employee'], 'Batas maksimal handphone per pegawai');
        Setting::set('kalapas_name',            $validated['kalapas_name'],            'Nama Kalapas penandatangan');
        Setting::set('kalapas_nip',             $validated['kalapas_nip'],             'NIP Kalapas');
        Setting::set('kakplp_name',             $validated['kakplp_name'],             'Nama Ka.KPLP');
        Setting::set('kakplp_nip',              $validated['kakplp_nip'],              'NIP Ka.KPLP');

        Setting::set('whatsapp_enabled',        $validated['whatsapp_enabled'] ? '1' : '0',   'Notifikasi WhatsApp aktif/nonaktif');
        Setting::set('whatsapp_node_url',       $validated['whatsapp_node_url'] ?? 'http://127.0.0.1:3721', 'URL service Node.js WhatsApp');
        Setting::set('whatsapp_api_key',        $validated['whatsapp_api_key'] ?? '',          'API key service WhatsApp');
        Setting::set('whatsapp_group_id',       $validated['whatsapp_group_id'] ?? '',         'ID grup/nomor tujuan notifikasi WhatsApp');
        Setting::set('whatsapp_notify_scan',        $validated['whatsapp_notify_scan'] ? '1' : '0',        'Kirim notif setiap scan');
        Setting::set('whatsapp_notify_anomaly',     $validated['whatsapp_notify_anomaly'] ? '1' : '0',     'Kirim notif setiap anomali');
        Setting::set('whatsapp_notify_daily_recap', $validated['whatsapp_notify_daily_recap'] ? '1' : '0', 'Kirim rekapitulasi harian ke WhatsApp');

        // Reset state cek koneksi
        $this->waStatus    = null;
        $this->waTestResult = null;

        session()->flash('success', 'Konfigurasi instansi, kop surat, dan batasan HP berhasil disimpan.');
    }

    /** Cek status koneksi service WhatsApp */
    public function checkWhatsappStatus(): void
    {
        Gate::authorize('manage-system-settings');

        $service = new WhatsappService();
        // Gunakan URL dari form (belum disimpan) agar bisa test sebelum simpan
        $this->waStatus = $service->checkStatus();
    }

    /** Kirim pesan uji coba WhatsApp */
    public function sendWhatsappTest(): void
    {
        Gate::authorize('manage-system-settings');

        if (empty($this->whatsapp_group_id)) {
            $this->waTestResult = ['success' => false, 'error' => 'ID grup/nomor tujuan belum diisi.'];
            return;
        }

        $service = new WhatsappService();
        $testMsg = "🧪 *Pesan Uji SIPANDA*\n\nIni adalah pesan uji notifikasi WhatsApp dari aplikasi SIPANDA.\nWaktu: " . now()->format('d/m/Y H:i:s');
        $this->waTestResult = $service->sendRaw($testMsg, $this->whatsapp_group_id ?: null);
    }

    /** Ambil daftar grup yang diikuti nomor bot WhatsApp */
    public function fetchWhatsappGroups(): void
    {
        Gate::authorize('manage-system-settings');

        $service = new WhatsappService();
        $this->waGroupsResult = $service->getGroups();
    }

    /** Pilih grup dari hasil pencarian otomatis */
    public function selectWhatsappGroup(string $groupId): void
    {
        $this->whatsapp_group_id = $groupId;
    }

    public function render()
    {
        return view('livewire.system.settings')
            ->layout('layouts.app', [
                'title'    => 'Pengaturan Instansi & Sistem',
                'subtitle' => 'Konfigurasi Kop Surat Laporan Resmi, Batasan Handphone, dan Pejabat Penandatangan',
            ]);
    }
}

