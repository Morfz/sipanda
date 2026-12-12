<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Setting extends Model
{
    use LogsActivity;

    protected $table = 'settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'description'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['key', 'value', 'description'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('settings')
            ->setDescriptionForEvent(fn (string $eventName) => "Pengaturan '{$this->key}' telah di-{$eventName}");
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        if ($this->key !== 'whatsapp_api_key') {
            return;
        }

        $props = $activity->properties?->toArray() ?? [];
        foreach (['attributes', 'old'] as $bucket) {
            if (isset($props[$bucket]['value']) && $props[$bucket]['value'] !== '' && $props[$bucket]['value'] !== null) {
                $props[$bucket]['value'] = '********';
            }
        }
        $activity->properties = collect($props);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::find($key);

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, mixed $value, ?string $description = null): static
    {
        $data = ['value' => (string) $value];
        if ($description !== null) {
            $data['description'] = $description;
        }

        $setting = static::updateOrCreate(['key' => $key], $data);
        if ($key === 'app_timezone') {
            \Illuminate\Support\Facades\Cache::forget('sipanda.app_timezone');
        }

        return $setting;
    }

    private static function str(string $key, string $default = '', ?string $configKey = null): string
    {
        return (string) static::get($key, $configKey ? config($configKey, $default) : $default);
    }

    private static function flag(string $key, bool $default = false, ?string $configKey = null): bool
    {
        $fallback = $configKey ? config($configKey, $default) : $default;

        return static::get($key, $fallback ? '1' : '0') === '1';
    }

    public static function maxPhonesPerEmployee(): int
    {
        return (int) static::get('max_phones_per_employee', config('sipanda.max_phones_per_employee', 2));
    }

    public static function backupRetentionDays(): int
    {
        return (int) static::get('backup_retention_days', config('sipanda.backup_retention_days', 30));
    }

    public static function qrPrefix(): string
    {
        return static::str('qr_prefix', 'SIPANDA-', 'sipanda.qr_prefix');
    }

    public static function timezone(): string
    {
        return static::str('app_timezone', 'Asia/Makassar', 'app.timezone');
    }

    public static function timezoneAbbr(): string
    {
        return match (static::timezone()) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Jayapura' => 'WIT',
            default => 'WITA',
        };
    }

    public static function institutionMinistry(): string
    {
        return static::str('institution_ministry', 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA', 'sipanda.institution_ministry');
    }

    public static function institutionRegionalOffice(): string
    {
        return static::str('institution_regional_office', 'KANTOR WILAYAH KALIMANTAN SELATAN', 'sipanda.institution_regional_office');
    }

    public static function institutionName(): string
    {
        return static::str('institution_name', 'Lapas Kelas II Banjarmasin', 'sipanda.institution_name');
    }

    public static function institutionShortName(): string
    {
        return static::str('institution_short_name', 'Lapas Kelas II Banjarmasin', 'sipanda.institution_short_name');
    }

    public static function institutionCity(): string
    {
        return static::str('institution_city', 'Banjarmasin', 'sipanda.institution_city');
    }

    public static function institutionAddress(): string
    {
        return static::str('institution_address', 'Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133', 'sipanda.institution_address');
    }

    public static function institutionPhone(): string
    {
        return static::str('institution_phone', '(0231) 203875', 'sipanda.institution_phone');
    }

    public static function institutionEmail(): string
    {
        return static::str('institution_email', 'lapas.banjarmasin@kemenkumham.go.id', 'sipanda.institution_email');
    }

    public static function institutionWebsite(): string
    {
        return static::str('institution_website', 'lapasbanjarmasin.kemenkumham.go.id', 'sipanda.institution_website');
    }

    public static function institutionLogo(): ?string
    {
        return static::get('institution_logo');
    }

    public static function institutionLogoUrl(): string
    {
        $custom = static::institutionLogo();
        if ($custom && Storage::disk('public')->exists($custom)) {
            return Storage::disk('public')->url($custom);
        }

        return asset('images/logo-kemenimipas.png');
    }

    public static function postName(): string
    {
        return static::str('post_name', 'Pos Pintu Utama (P2U)', 'sipanda.post_name');
    }

    public static function kalapasTitle(): string
    {
        return static::str('kalapas_title', 'Kepala Lembaga Pemasyarakatan', 'sipanda.kalapas_title');
    }

    public static function kalapasName(): string
    {
        return static::str('kalapas_name', 'Yusup Gunawan, A.Md.I.P., S.H., M.H.');
    }

    public static function kalapasNip(): string
    {
        return static::str('kalapas_nip', '197505121998031001');
    }

    public static function kakplpTitle(): string
    {
        return static::str('kakplp_title', 'Kasubsi Keamanan', 'sipanda.kakplp_title');
    }

    public static function kakplpName(): string
    {
        return static::str('kakplp_name', 'Dedi Supriyadi, S.H.');
    }

    public static function kakplpNip(): string
    {
        return static::str('kakplp_nip', '198204152003121002');
    }

    public static function lastBackupAt(): ?string
    {
        return static::get('last_backup_at');
    }

    public static function lastBackupStatus(): string
    {
        return static::str('last_backup_status', 'none');
    }

    public static function lastBackupSize(): int
    {
        return (int) static::get('last_backup_size', 0);
    }

    public static function lastBackupFile(): ?string
    {
        return static::get('last_backup_file');
    }

    public static function whatsappEnabled(): bool
    {
        return static::flag('whatsapp_enabled', false);
    }

    public static function whatsappNodeUrl(): string
    {
        return static::str('whatsapp_node_url', 'http://127.0.0.1:3721');
    }

    public static function whatsappApiKey(): string
    {
        return static::str('whatsapp_api_key');
    }

    public static function whatsappGroupId(): string
    {
        return static::str('whatsapp_group_id');
    }

    public static function whatsappNotifyScan(): bool
    {
        return static::flag('whatsapp_notify_scan', true);
    }

    public static function whatsappNotifyAnomaly(): bool
    {
        return static::flag('whatsapp_notify_anomaly', true);
    }

    public static function whatsappNotifyDailyRecap(): bool
    {
        return static::flag('whatsapp_notify_daily_recap', true);
    }

    public static function whatsappReminderEnabled(): bool
    {
        return static::flag('whatsapp_reminder_enabled', true, 'sipanda.whatsapp_reminder_enabled');
    }

    public static function whatsappReminderTime(): string
    {
        return static::str('whatsapp_reminder_time', '17:00', 'sipanda.whatsapp_reminder_time');
    }

    public static function whatsappReminderTarget(): string
    {
        return static::str('whatsapp_reminder_target', '', 'sipanda.whatsapp_reminder_target');
    }

    public static function whatsappReportEnabled(): bool
    {
        return static::flag('whatsapp_report_enabled', true, 'sipanda.whatsapp_report_enabled');
    }

    public static function whatsappReportTime(): string
    {
        return static::str('whatsapp_report_time', '23:55', 'sipanda.whatsapp_report_time');
    }

    public static function whatsappReportTarget(): string
    {
        return static::str('whatsapp_report_target', '', 'sipanda.whatsapp_report_target');
    }
}
