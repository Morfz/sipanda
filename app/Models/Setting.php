<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Setting extends Model
{
    use LogsActivity;

    protected $table = 'settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    /**
     * Konfigurasi pencatatan log aktivitas Spatie.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['key', 'value', 'description'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('settings')
            ->setDescriptionForEvent(fn (string $eventName) => "Pengaturan '{$this->key}' telah di-{$eventName}");
    }

    /**
     * Ambil nilai pengaturan berdasarkan kunci.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::find($key);

        return $setting ? $setting->value : $default;
    }

    /**
     * Simpan atau perbarui nilai pengaturan.
     */
    public static function set(string $key, mixed $value, ?string $description = null): static
    {
        $data = ['value' => (string) $value];

        if ($description !== null) {
            $data['description'] = $description;
        }

        return static::updateOrCreate(['key' => $key], $data);
    }

    /**
     * Batas maksimal HP per pegawai (default: 2).
     */
    public static function maxPhonesPerEmployee(): int
    {
        return (int) static::get('max_phones_per_employee', config('sipanda.max_phones_per_employee', 2));
    }

    /**
     * Retensi berkas cadangan data otomatis (hari, default: 30).
     */
    public static function backupRetentionDays(): int
    {
        return (int) static::get('backup_retention_days', config('sipanda.backup_retention_days', 30));
    }

    /**
     * Prefiks kode QR baru (default: SIPANDA-).
     */
    public static function qrPrefix(): string
    {
        return (string) static::get('qr_prefix', config('sipanda.qr_prefix', 'SIPANDA-'));
    }

    /**
     * Zona waktu resmi sistem (default: Asia/Makassar - WITA).
     */
    public static function timezone(): string
    {
        return (string) static::get('app_timezone', config('app.timezone', 'Asia/Makassar'));
    }

    /**
     * Singkatan zona waktu resmi (WITA / WIB / WIT).
     */
    public static function timezoneAbbr(): string
    {
        $tz = static::timezone();

        return match ($tz) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar', 'Asia/Ujung_Pandang' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WITA',
        };
    }

    /**
     * Kementerian / Lembaga Induk resmi untuk kop laporan.
     */
    public static function institutionMinistry(): string
    {
        return (string) static::get('institution_ministry', config('sipanda.institution_ministry', 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA'));
    }

    /**
     * Kantor Wilayah (Kanwil) resmi untuk kop laporan.
     */
    public static function institutionRegionalOffice(): string
    {
        return (string) static::get('institution_regional_office', config('sipanda.institution_regional_office', 'KANTOR WILAYAH KALIMANTAN SELATAN'));
    }

    /**
     * Nama resmi instansi pemasyarakatan.
     */
    public static function institutionName(): string
    {
        return (string) static::get('institution_name', config('sipanda.institution_name', 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin'));
    }

    /**
     * Nama singkat / panggilan instansi pemasyarakatan.
     */
    public static function institutionShortName(): string
    {
        return (string) static::get('institution_short_name', config('sipanda.institution_short_name', 'Lapas Narkotika Banjarmasin'));
    }

    /**
     * Kota / domisili penerbitan dokumen dan laporan.
     */
    public static function institutionCity(): string
    {
        return (string) static::get('institution_city', config('sipanda.institution_city', 'Banjarmasin'));
    }

    /**
     * Alamat resmi instansi pemasyarakatan.
     */
    public static function institutionAddress(): string
    {
        return (string) static::get('institution_address', config('sipanda.institution_address', 'Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133'));
    }

    /**
     * Kontak dan telepon resmi instansi pemasyarakatan.
     */
    public static function institutionPhone(): string
    {
        return (string) static::get('institution_phone', config('sipanda.institution_phone', '(0231) 203875'));
    }

    /**
     * Alamat surel / email resmi instansi.
     */
    public static function institutionEmail(): string
    {
        return (string) static::get('institution_email', config('sipanda.institution_email', 'lapasnarkotika.banjarmasin@kemenkumham.go.id'));
    }

    /**
     * Laman web / situs resmi instansi.
     */
    public static function institutionWebsite(): string
    {
        return (string) static::get('institution_website', config('sipanda.institution_website', 'lapasbanjarmasin.kemenkumham.go.id'));
    }

    /**
     * Path berkas logo kustom instansi (jika diunggah).
     */
    public static function institutionLogo(): ?string
    {
        return static::get('institution_logo');
    }

    /**
     * URL logo instansi (kustom atau bawaan).
     */
    public static function institutionLogoUrl(): string
    {
        $custom = static::institutionLogo();
        if ($custom && Storage::disk('public')->exists($custom)) {
            return Storage::disk('public')->url($custom);
        }

        return asset('images/logo-kemenimipas.png');
    }

    /**
     * Nama pos pemeriksaan penjagaan utama.
     */
    public static function postName(): string
    {
        return (string) static::get('post_name', config('sipanda.post_name', 'Pos Pintu Utama (P2U)'));
    }

    /**
     * Sebutan jabatan Kepala Lembaga Pemasyarakatan (Kalapas).
     */
    public static function kalapasTitle(): string
    {
        return (string) static::get('kalapas_title', config('sipanda.kalapas_title', 'Kepala Lembaga Pemasyarakatan'));
    }

    /**
     * Nama pejabat Kepala Lembaga Pemasyarakatan (Kalapas).
     */
    public static function kalapasName(): string
    {
        return (string) static::get('kalapas_name', 'Yusup Gunawan, A.Md.I.P., S.H., M.H.');
    }

    /**
     * NIP Kepala Lembaga Pemasyarakatan (Kalapas).
     */
    public static function kalapasNip(): string
    {
        return (string) static::get('kalapas_nip', '197505121998031001');
    }

    /**
     * Sebutan jabatan Kepala Kesatuan Pengamanan Lapas (Ka.KPLP).
     */
    public static function kakplpTitle(): string
    {
        return (string) static::get('kakplp_title', config('sipanda.kakplp_title', 'Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)'));
    }

    /**
     * Nama pejabat Kepala Kesatuan Pengamanan Lapas (Ka.KPLP).
     */
    public static function kakplpName(): string
    {
        return (string) static::get('kakplp_name', 'Dedi Supriyadi, S.H.');
    }

    /**
     * NIP Kepala Kesatuan Pengamanan Lapas (Ka.KPLP).
     */
    public static function kakplpNip(): string
    {
        return (string) static::get('kakplp_nip', '198204152003121002');
    }

    /**
     * Waktu stempel pencadangan data terakhir.
     */
    public static function lastBackupAt(): ?string
    {
        return static::get('last_backup_at');
    }

    /**
     * Status pencadangan data terakhir (none, success, failed).
     */
    public static function lastBackupStatus(): string
    {
        return (string) static::get('last_backup_status', 'none');
    }

    /**
     * Ukuran berkas cadangan data terakhir dalam byte.
     */
    public static function lastBackupSize(): int
    {
        return (int) static::get('last_backup_size', 0);
    }

    /**
     * Nama berkas cadangan data terakhir.
     */
    public static function lastBackupFile(): ?string
    {
        return static::get('last_backup_file');
    }

    // ─── WhatsApp Notification Settings ──────────────────────────────────────

    /** Apakah notifikasi WhatsApp diaktifkan? */
    public static function whatsappEnabled(): bool
    {
        return static::get('whatsapp_enabled', '0') === '1';
    }

    /** URL service Node.js Baileys (default: http://127.0.0.1:3721). */
    public static function whatsappNodeUrl(): string
    {
        return (string) static::get('whatsapp_node_url', 'http://127.0.0.1:3721');
    }

    /** API key untuk service Node.js (kosong = tanpa autentikasi). */
    public static function whatsappApiKey(): string
    {
        return (string) static::get('whatsapp_api_key', '');
    }

    /** ID grup atau nomor tujuan WhatsApp. */
    public static function whatsappGroupId(): string
    {
        return (string) static::get('whatsapp_group_id', '');
    }

    /** Kirim notifikasi setiap scan berhasil? */
    public static function whatsappNotifyScan(): bool
    {
        return static::get('whatsapp_notify_scan', '1') === '1';
    }

    /** Kirim notifikasi setiap anomali/pelanggaran? */
    public static function whatsappNotifyAnomaly(): bool
    {
        return static::get('whatsapp_notify_anomaly', '1') === '1';
    }

    /** Kirim rekapitulasi harian ke WhatsApp? */
    public static function whatsappNotifyDailyRecap(): bool
    {
        return static::get('whatsapp_notify_daily_recap', '1') === '1';
    }

    /** Apakah pengingat (reminder) otomatis untuk validator diaktifkan? */
    public static function whatsappReminderEnabled(): bool
    {
        return static::get('whatsapp_reminder_enabled', config('sipanda.whatsapp_reminder_enabled', true) ? '1' : '0') === '1';
    }

    /** Jam pengiriman pengingat validasi harian (format HH:mm, default: 17:00). */
    public static function whatsappReminderTime(): string
    {
        return (string) static::get('whatsapp_reminder_time', config('sipanda.whatsapp_reminder_time', '17:00'));
    }

    /** Nomor atau grup tujuan khusus pengingat validator (opsional, fallback ke groupId jika kosong). */
    public static function whatsappReminderTarget(): string
    {
        return (string) static::get('whatsapp_reminder_target', config('sipanda.whatsapp_reminder_target', ''));
    }

    /** Apakah pengiriman laporan harian otomatis ke WhatsApp diaktifkan? */
    public static function whatsappReportEnabled(): bool
    {
        return static::get('whatsapp_report_enabled', config('sipanda.whatsapp_report_enabled', true) ? '1' : '0') === '1';
    }

    /** Jam pengiriman laporan harian otomatis PDF ke WhatsApp (format HH:mm, default: 23:55). */
    public static function whatsappReportTime(): string
    {
        return (string) static::get('whatsapp_report_time', config('sipanda.whatsapp_report_time', '23:55'));
    }

    /** Nomor atau grup tujuan pengiriman laporan harian (opsional, fallback ke groupId jika kosong). */
    public static function whatsappReportTarget(): string
    {
        return (string) static::get('whatsapp_report_target', config('sipanda.whatsapp_report_target', ''));
    }
}
