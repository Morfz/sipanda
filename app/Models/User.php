<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, LogsActivity, SoftDeletes;

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'nip',
        'email',
        'password',
        'is_active',
        'must_change_password',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Atribut yang dikonversi tipe datanya (casts).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Konfigurasi pencatatan log aktivitas Spatie.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'username', 'nip', 'email', 'is_active', 'must_change_password'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('users');
    }

    /**
     * Periksa apakah akun pengguna ini memiliki riwayat pada tabel mana pun di sistem:
     * - phone_logs (sebagai petugas pemindai/scanned_by)
     * - daily_validations (sebagai validator/validated_by)
     * - phones (sebagai approver/approved_by)
     * - violations (sebagai petugas penindak/handled_by)
     * - activity_log (sebagai pelaku/causer aktivitas)
     */
    public function hasHistory(): bool
    {
        return PhoneLog::where('scanned_by', $this->id)->exists()
            || DailyValidation::where('validated_by', $this->id)->exists()
            || Phone::where('approved_by', $this->id)->exists()
            || Violation::where('handled_by', $this->id)->exists()
            || \Spatie\Activitylog\Models\Activity::where('causer_id', $this->id)
                ->whereIn('causer_type', [$this->getMorphClass(), 'users', 'user', static::class])
                ->exists();
    }

    /**
     * Tampilkan nama dengan label '(diarsipkan)' jika akun berada dalam status soft delete.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->trashed() ? "{$this->name} (diarsipkan)" : $this->name;
    }
}
