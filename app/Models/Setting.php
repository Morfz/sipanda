<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
     * Nama resmi instansi pemasyarakatan.
     */
    public static function institutionName(): string
    {
        return (string) static::get('institution_name', config('sipanda.institution_name', 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin'));
    }

    /**
     * Alamat resmi instansi pemasyarakatan.
     */
    public static function institutionAddress(): string
    {
        return (string) static::get('institution_address', 'Jl. Pangeran Antasari No. 1, Kec. Klangenan, Kab. Banjarmasin, Jawa Barat 45156');
    }

    /**
     * Kontak dan telepon resmi instansi pemasyarakatan.
     */
    public static function institutionPhone(): string
    {
        return (string) static::get('institution_phone', 'Telepon: (0231) 830388 | Email: lapas.narkotika.banjarmasin@kemenkumham.go.id');
    }

    /**
     * Nama pos pemeriksaan penjagaan utama.
     */
    public static function postName(): string
    {
        return (string) static::get('post_name', config('sipanda.post_name', 'Pos Pintu Utama (P2U)'));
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
}
