<?php

namespace App\Livewire\System;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Settings extends Component
{
    use WithFileUploads;

    // ─── Bagian 1: Hierarki Kementerian & Kantor Wilayah (Header Kop Surat) ────
    public string $institution_ministry = '';
    public string $institution_regional_office = '';

    // ─── Bagian 2: Identitas Satuan Kerja (UPT) & Pos Pengawasan ─────────────
    public string $institution_name = '';
    public string $institution_short_name = '';
    public string $institution_city = '';
    public string $institution_address = '';
    public string $institution_phone = '';
    public string $institution_email = '';
    public string $institution_website = '';
    public string $post_name = '';

    // ─── Bagian 3: Logo Instansi ──────────────────────────────────────────────
    public $new_logo = null;
    public ?string $current_logo_url = null;

    // ─── Bagian 4: Pejabat Berwenang Penandatangan Laporan ─────────────────────
    public string $kakplp_title = '';
    public string $kakplp_name = '';
    public string $kakplp_nip = '';

    public string $kalapas_title = '';
    public string $kalapas_name = '';
    public string $kalapas_nip = '';

    // ─── Bagian 5: Kebijakan Operasional & Sistem ─────────────────────────────
    public int $max_phones_per_employee = 2;
    public int $backup_retention_days = 30;
    public string $qr_prefix = 'SIPANDA-';
    public string $app_timezone = 'Asia/Makassar';

    // ─── Bagian 6: Notifikasi & Otomasi WhatsApp ──────────────────────────────
    public bool   $whatsapp_enabled            = false;
    public string $whatsapp_node_url           = 'http://127.0.0.1:3721';
    public string $whatsapp_api_key            = '';
    public string $whatsapp_group_id           = '';
    public bool   $whatsapp_notify_scan        = true;
    public bool   $whatsapp_notify_anomaly     = true;
    public bool   $whatsapp_notify_daily_recap = true;

    // Otomasi Pengingat Validasi Kasubsi Keamanan
    public bool   $whatsapp_reminder_enabled   = true;
    public string $whatsapp_reminder_time      = '17:00';
    public string $whatsapp_reminder_target    = '';

    // Otomasi Pengiriman Laporan Harian
    public bool   $whatsapp_report_enabled     = true;
    public string $whatsapp_report_time        = '23:55';
    public string $whatsapp_report_target      = '';

    // Status cek koneksi & alat uji WA (sementara, tidak disimpan)
    public ?array $waStatus = null;
    public ?array $waTestResult  = null;
    public ?array $waGroupsResult = null;
    public ?array $waReminderTestResult = null;
    public ?array $waReportTestResult = null;

    // Pembersihan Data Demo (Database Reset)
    public bool   $showCleanModal          = false;
    public string $cleanConfirmationText   = '';
    public bool   $wipeUsersInClean        = false;
    public ?array $databaseSummary         = null;

    protected function rules(): array
    {
        return [
            'institution_ministry'        => ['required', 'string', 'max:255'],
            'institution_regional_office' => ['required', 'string', 'max:255'],
            'institution_name'            => ['required', 'string', 'max:255'],
            'institution_short_name'      => ['required', 'string', 'max:100'],
            'institution_city'            => ['required', 'string', 'max:100'],
            'institution_address'         => ['required', 'string', 'max:500'],
            'institution_phone'           => ['required', 'string', 'max:255'],
            'institution_email'           => ['nullable', 'email', 'max:255'],
            'institution_website'         => ['nullable', 'string', 'max:255'],
            'post_name'                   => ['required', 'string', 'max:100'],
            'new_logo'                    => ['nullable', 'image', 'max:2048'],

            'kakplp_title'                => ['required', 'string', 'max:255'],
            'kakplp_name'                 => ['required', 'string', 'max:255'],
            'kakplp_nip'                  => ['required', 'string', 'max:30'],
            'kalapas_title'               => ['required', 'string', 'max:255'],
            'kalapas_name'                => ['required', 'string', 'max:255'],
            'kalapas_nip'                 => ['required', 'string', 'max:30'],

            'max_phones_per_employee'     => ['required', 'integer', 'min:1', 'max:5'],
            'backup_retention_days'       => ['required', 'integer', 'min:1', 'max:365'],
            'qr_prefix'                   => ['required', 'string', 'min:2', 'max:20', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'app_timezone'                => ['required', 'string', 'in:Asia/Makassar,Asia/Jakarta,Asia/Jayapura'],

            'whatsapp_enabled'            => ['boolean'],
            'whatsapp_node_url'           => ['required_if:whatsapp_enabled,true', 'nullable', 'string', 'max:255', 'url'],
            'whatsapp_api_key'            => ['nullable', 'string', 'max:255'],
            'whatsapp_group_id'           => ['required_if:whatsapp_enabled,true', 'nullable', 'string', 'max:255'],
            'whatsapp_notify_scan'        => ['boolean'],
            'whatsapp_notify_anomaly'     => ['boolean'],
            'whatsapp_notify_daily_recap' => ['boolean'],

            'whatsapp_reminder_enabled'   => ['boolean'],
            'whatsapp_reminder_time'      => ['required_if:whatsapp_reminder_enabled,true', 'regex:/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/'],
            'whatsapp_reminder_target'    => ['nullable', 'string', 'max:255'],

            'whatsapp_report_enabled'     => ['boolean'],
            'whatsapp_report_time'        => ['required_if:whatsapp_report_enabled,true', 'regex:/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/'],
            'whatsapp_report_target'      => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'institution_ministry.required'        => 'Kementerian / Lembaga induk wajib diisi untuk baris 1 kop naskah dinas.',
            'institution_regional_office.required' => 'Kantor Wilayah wajib diisi untuk baris 2 kop naskah dinas.',
            'institution_name.required'            => 'Nama resmi satuan kerja / instansi wajib diisi.',
            'institution_short_name.required'      => 'Nama singkat instansi wajib diisi untuk judul bilah navigasi.',
            'institution_city.required'            => 'Kota/domisili instansi wajib diisi untuk titimangsa naskah dinas.',
            'institution_address.required'         => 'Alamat instansi wajib diisi untuk kop surat laporan.',
            'institution_phone.required'           => 'Nomor telepon/kontak instansi wajib diisi.',
            'institution_email.email'              => 'Format alamat surel (email) tidak valid.',
            'post_name.required'                   => 'Nama pos pemeriksaan wajib diisi.',
            'new_logo.image'                       => 'Berkas logo harus berupa gambar yang valid (PNG, JPG, JPEG, WEBP).',
            'new_logo.max'                         => 'Ukuran berkas logo maksimal adalah 2 MB.',

            'kakplp_title.required'                => 'Sebutan jabatan pemeriksa wajib diisi.',
            'kakplp_name.required'                 => 'Nama pemeriksa laporan wajib diisi.',
            'kakplp_nip.required'                  => 'NIP pemeriksa wajib diisi.',
            'kalapas_title.required'               => 'Sebutan jabatan pengesah wajib diisi.',
            'kalapas_name.required'                => 'Nama pengesah penandatangan laporan wajib diisi.',
            'kalapas_nip.required'                 => 'NIP pengesah wajib diisi.',

            'max_phones_per_employee.required'     => 'Batas maksimal HP per pegawai wajib diisi.',
            'max_phones_per_employee.min'          => 'Batas minimal adalah 1 handphone per pegawai.',
            'max_phones_per_employee.max'          => 'Batas maksimal adalah 5 handphone per pegawai.',
            'backup_retention_days.required'       => 'Masa retensi cadangan data wajib diisi.',
            'backup_retention_days.min'            => 'Masa retensi minimal adalah 1 hari.',
            'backup_retention_days.max'            => 'Masa retensi maksimal adalah 365 hari.',
            'qr_prefix.required'                   => 'Prefiks kode QR wajib diisi.',
            'qr_prefix.regex'                      => 'Prefiks kode QR hanya boleh memuat huruf, angka, tanda strip (-), atau garis bawah (_).',
            'app_timezone.required'                => 'Zona waktu sistem wajib dipilih.',

            'whatsapp_node_url.required_if'        => 'URL service WhatsApp wajib diisi jika notifikasi diaktifkan.',
            'whatsapp_node_url.url'                => 'URL service WhatsApp harus berformat URL yang valid (mis. http://127.0.0.1:3721).',
            'whatsapp_group_id.required_if'        => 'ID grup/nomor WhatsApp tujuan wajib diisi jika notifikasi diaktifkan.',

            'whatsapp_reminder_time.required_if'   => 'Jam pengiriman reminder wajib diisi (format HH:mm).',
            'whatsapp_reminder_time.regex'         => 'Format jam pengingat harus berupa HH:mm (contoh: 17:00).',
            'whatsapp_report_time.required_if'     => 'Jam pengiriman laporan otomatis wajib diisi (format HH:mm).',
            'whatsapp_report_time.regex'           => 'Format jam laporan harus berupa HH:mm (contoh: 23:55).',
        ];
    }

    public function mount(): void
    {
        Gate::authorize('manage-system-settings');

        $this->institution_ministry        = Setting::institutionMinistry();
        $this->institution_regional_office = Setting::institutionRegionalOffice();
        $this->institution_name            = Setting::institutionName();
        $this->institution_short_name      = Setting::institutionShortName();
        $this->institution_city            = Setting::institutionCity();
        $this->institution_address         = Setting::institutionAddress();
        $this->institution_phone           = Setting::institutionPhone();
        $this->institution_email           = Setting::institutionEmail();
        $this->institution_website         = Setting::institutionWebsite();
        $this->post_name                   = Setting::postName();
        $this->current_logo_url            = Setting::institutionLogoUrl();

        $this->kakplp_title                = Setting::kakplpTitle();
        $this->kakplp_name                 = Setting::kakplpName();
        $this->kakplp_nip                  = Setting::kakplpNip();

        $this->kalapas_title               = Setting::kalapasTitle();
        $this->kalapas_name                = Setting::kalapasName();
        $this->kalapas_nip                 = Setting::kalapasNip();

        $this->max_phones_per_employee     = Setting::maxPhonesPerEmployee();
        $this->backup_retention_days       = Setting::backupRetentionDays();
        $this->qr_prefix                   = Setting::qrPrefix();
        $this->app_timezone                = Setting::timezone();

        $this->whatsapp_enabled            = Setting::whatsappEnabled();
        $this->whatsapp_node_url           = Setting::whatsappNodeUrl();
        $this->whatsapp_api_key            = Setting::whatsappApiKey();
        $this->whatsapp_group_id           = Setting::whatsappGroupId();
        $this->whatsapp_notify_scan        = Setting::whatsappNotifyScan();
        $this->whatsapp_notify_anomaly     = Setting::whatsappNotifyAnomaly();
        $this->whatsapp_notify_daily_recap = Setting::whatsappNotifyDailyRecap();

        $this->whatsapp_reminder_enabled   = Setting::whatsappReminderEnabled();
        $this->whatsapp_reminder_time      = Setting::whatsappReminderTime();
        $this->whatsapp_reminder_target    = Setting::whatsappReminderTarget();

        $this->whatsapp_report_enabled     = Setting::whatsappReportEnabled();
        $this->whatsapp_report_time        = Setting::whatsappReportTime();
        $this->whatsapp_report_target      = Setting::whatsappReportTarget();
    }

    public function saveSettings(): void
    {
        Gate::authorize('manage-system-settings');
        if (! auth()->user()->hasAnyRole(UserRole::adminRoles())) {
            session()->flash('error', 'Hanya Admin yang berwenang mengubah konfigurasi sistem.');
            return;
        }

        $validated = $this->validate();

        // 1. Simpan Hierarki Kementerian & Satuan Kerja
        Setting::set('institution_ministry',        $validated['institution_ministry'],        'Kementerian / Lembaga induk kop naskah dinas');
        Setting::set('institution_regional_office', $validated['institution_regional_office'], 'Kantor Wilayah kop naskah dinas');
        Setting::set('institution_name',            $validated['institution_name'],            'Nama resmi instansi pemasyarakatan');
        Setting::set('institution_short_name',      $validated['institution_short_name'],      'Nama singkat UPT pemasyarakatan');
        Setting::set('institution_city',            $validated['institution_city'],            'Kota domisili titimangsa laporan');
        Setting::set('institution_address',         $validated['institution_address'],         'Alamat lengkap kantor untuk kop surat');
        Setting::set('institution_phone',           $validated['institution_phone'],           'Kontak telepon instansi');
        Setting::set('institution_email',           $validated['institution_email'] ?? '',     'Alamat email resmi instansi');
        Setting::set('institution_website',         $validated['institution_website'] ?? '',   'Laman website resmi instansi');
        Setting::set('post_name',                   $validated['post_name'],                   'Nama pos pengawasan utama');

        // 2. Simpan Pejabat Penandatangan
        Setting::set('kakplp_title',                $validated['kakplp_title'],                'Sebutan jabatan pemeriksa (Kasubsi Keamanan)');
        Setting::set('kakplp_name',                 $validated['kakplp_name'],                 'Nama pejabat pemeriksa');
        Setting::set('kakplp_nip',                  $validated['kakplp_nip'],                  'NIP pejabat pemeriksa');
        Setting::set('kalapas_title',               $validated['kalapas_title'],               'Sebutan jabatan pengesah (Kalapas/Karutan)');
        Setting::set('kalapas_name',                $validated['kalapas_name'],                'Nama pejabat pengesah');
        Setting::set('kalapas_nip',                 $validated['kalapas_nip'],                 'NIP pejabat pengesah');

        // 3. Simpan Kebijakan Operasional
        Setting::set('max_phones_per_employee',     (string) $validated['max_phones_per_employee'], 'Batas maksimal handphone per pegawai');
        Setting::set('backup_retention_days',       (string) $validated['backup_retention_days'],   'Masa retensi berkas cadangan data');
        Setting::set('qr_prefix',                   $validated['qr_prefix'],                        'Prefiks kode QR baru');
        Setting::set('app_timezone',                $validated['app_timezone'],                     'Zona waktu resmi sistem');
        config(['app.timezone' => $validated['app_timezone']]);
        date_default_timezone_set($validated['app_timezone']);

        // 4. Unggah Logo Kustom (jika ada berkas baru)
        if ($this->new_logo) {
            $existing = Setting::institutionLogo();
            if ($existing && Storage::disk('public')->exists($existing)) {
                Storage::disk('public')->delete($existing);
            }

            $logoPath = $this->new_logo->store('logos', 'public');
            Setting::set('institution_logo', $logoPath, 'Berkas logo kustom instansi');
            $this->new_logo = null;
            $this->current_logo_url = Setting::institutionLogoUrl();
        }

        // 5. Simpan Pengaturan WhatsApp & Otomasi Jadwal
        Setting::set('whatsapp_enabled',            $validated['whatsapp_enabled'] ? '1' : '0',   'Notifikasi WhatsApp aktif/nonaktif');
        Setting::set('whatsapp_node_url',           $validated['whatsapp_node_url'] ?? 'http://127.0.0.1:3721', 'URL service Node.js WhatsApp');
        Setting::set('whatsapp_api_key',            $validated['whatsapp_api_key'] ?? '',          'API key service WhatsApp');
        Setting::set('whatsapp_group_id',           $validated['whatsapp_group_id'] ?? '',         'ID grup/nomor tujuan notifikasi WhatsApp');
        Setting::set('whatsapp_notify_scan',        $validated['whatsapp_notify_scan'] ? '1' : '0',        'Kirim notif setiap scan');
        Setting::set('whatsapp_notify_anomaly',     $validated['whatsapp_notify_anomaly'] ? '1' : '0',     'Kirim notif setiap anomali');
        Setting::set('whatsapp_notify_daily_recap', $validated['whatsapp_notify_daily_recap'] ? '1' : '0', 'Kirim rekapitulasi harian ke WhatsApp');

        // Pengingat Validasi Kasubsi Keamanan
        Setting::set('whatsapp_reminder_enabled',   $validated['whatsapp_reminder_enabled'] ? '1' : '0', 'Aktifkan pengingat validasi harian');
        Setting::set('whatsapp_reminder_time',      $validated['whatsapp_reminder_time'] ?? '17:00',     'Jam pengiriman pengingat validasi');
        Setting::set('whatsapp_reminder_target',    $validated['whatsapp_reminder_target'] ?? '',        'Tujuan nomor/grup pengingat validator');

        // Pengiriman Laporan Harian
        Setting::set('whatsapp_report_enabled',     $validated['whatsapp_report_enabled'] ? '1' : '0',   'Aktifkan pengiriman laporan harian otomatis');
        Setting::set('whatsapp_report_time',        $validated['whatsapp_report_time'] ?? '23:55',       'Jam pengiriman laporan harian');
        Setting::set('whatsapp_report_target',      $validated['whatsapp_report_target'] ?? '',          'Tujuan nomor/grup laporan harian');

        // Reset state cek koneksi
        $this->waStatus             = null;
        $this->waTestResult         = null;
        $this->waReminderTestResult = null;
        $this->waReportTestResult   = null;

        session()->flash('success', 'Konfigurasi instansi, kop surat, dan batasan HP berhasil disimpan.');
    }

    /** Kembalikan logo instansi ke default logo Kementerian */
    public function resetLogo(): void
    {
        Gate::authorize('manage-system-settings');
        if (! auth()->user()->hasAnyRole(UserRole::adminRoles())) {
            session()->flash('error', 'Hanya Admin yang berwenang mengubah konfigurasi sistem.');
            return;
        }

        $existing = Setting::institutionLogo();
        if ($existing && Storage::disk('public')->exists($existing)) {
            Storage::disk('public')->delete($existing);
        }

        Setting::set('institution_logo', '', 'Logo instansi bawaan kementerian');
        $this->new_logo = null;
        $this->current_logo_url = Setting::institutionLogoUrl();

        session()->flash('success', 'Logo instansi berhasil dikembalikan ke logo resmi default.');
    }

    /** Cek status koneksi service WhatsApp */
    public function checkWhatsappStatus(): void
    {
        Gate::authorize('manage-system-settings');

        $service = new WhatsappService();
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

    /** Kirim pesan pengingat validasi uji coba */
    public function sendValidatorReminderTest(): void
    {
        Gate::authorize('manage-system-settings');

        $to = $this->whatsapp_reminder_target ?: ($this->whatsapp_group_id ?: null);
        if (empty($to)) {
            $this->waReminderTestResult = ['success' => false, 'error' => 'ID grup atau nomor WhatsApp tujuan pengingat belum diisi.'];
            return;
        }

        $service = new WhatsappService();
        $summaryData = [
            'date' => now()->format('Y-m-d'),
            'institution_name' => $this->institution_name ?: Setting::institutionName(),
            'post_name' => $this->post_name ?: Setting::postName(),
            'kakplp_name' => $this->kakplp_name ?: Setting::kakplpName(),
            'kakplp_title' => $this->kakplp_title ?: Setting::kakplpTitle(),
            'total_scans' => 12,
            'total_in' => 8,
            'total_out' => 4,
            'total_anomalies' => 0,
        ];

        $this->waReminderTestResult = $service->sendValidatorReminder($summaryData, $to);
    }

    /** Kirim laporan harian otomatis uji coba beserta PDF */
    public function sendDailyReportTest(): void
    {
        Gate::authorize('manage-system-settings');

        $to = $this->whatsapp_report_target ?: ($this->whatsapp_group_id ?: null);
        if (empty($to)) {
            $this->waReportTestResult = ['success' => false, 'error' => 'ID grup atau nomor WhatsApp tujuan laporan belum diisi.'];
            return;
        }

        $reportService = app(ReportService::class);
        $waService = new WhatsappService();

        $today = now()->format('Y-m-d');
        $reportData = $reportService->getReportData([
            'type' => 'daily',
            'date_from' => $today,
            'date_to' => $today,
        ]);

        $this->waReportTestResult = $waService->sendRecap($reportData, null, $to);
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

    /** Buka modal konfirmasi pembersihan data demo */
    public function openCleanModal(): void
    {
        Gate::authorize('manage-system-settings');
        $this->databaseSummary = app(\App\Services\DatabaseCleanupService::class)->getSummary();
        $this->cleanConfirmationText = '';
        $this->wipeUsersInClean = false;
        $this->showCleanModal = true;
    }

    /** Tutup modal konfirmasi pembersihan */
    public function closeCleanModal(): void
    {
        $this->showCleanModal = false;
        $this->cleanConfirmationText = '';
        $this->wipeUsersInClean = false;
    }

    /** Eksekusi pembersihan seluruh data demo */
    public function executeCleanDemoData(\App\Services\DatabaseCleanupService $cleanupService): void
    {
        Gate::authorize('manage-system-settings');
        if (! auth()->user()->hasAnyRole(UserRole::adminRoles())) {
            session()->flash('error', 'Hanya Admin yang berwenang membersihkan data sistem.');
            return;
        }

        if (trim(strtoupper($this->cleanConfirmationText)) !== 'BERSIHKAN') {
            $this->addError('cleanConfirmationText', "Ketik kata 'BERSIHKAN' dengan huruf kapital untuk mengonfirmasi.");
            return;
        }

        $result = $cleanupService->cleanDemoData($this->wipeUsersInClean);

        $this->showCleanModal = false;
        $this->cleanConfirmationText = '';
        $this->wipeUsersInClean = false;
        $this->databaseSummary = $cleanupService->getSummary();

        session()->flash('success', "Seluruh data demo berhasil dibersihkan ({$result['deleted_employees']} pegawai, {$result['deleted_phones']} HP, {$result['deleted_logs']} log scan). Basis data kini 100% bersih.");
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
