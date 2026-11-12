<?php

namespace App\Models;

use App\Enums\PhoneStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Phone extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $table = 'phones';

    protected $fillable = [
        'employee_id',
        'brand',
        'model',
        'color',
        'imei',
        'phone_number',
        'qr_token',
        'status',
        'current_location',
        'registered_at',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => PhoneStatus::class,
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Konfigurasi log aktivitas Spatie.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'employee_id',
                'brand',
                'model',
                'color',
                'imei',
                'phone_number',
                'status',
                'current_location',
                'approved_by',
                'approved_at',
                'notes',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('phones')
            ->setDescriptionForEvent(function (string $eventName) {
                $employeeName = $this->employee ? $this->employee->full_name : 'Pegawai #' . $this->employee_id;
                $maskedToken = !empty($this->qr_token)
                    ? (substr($this->qr_token, 0, 10) . '****')
                    : '-';
                return "Perangkat HP {$this->brand} {$this->model} ({$maskedToken}) milik {$employeeName} telah di-{$eventName}";
            });
    }

    /**
     * Relasi ke data pegawai pemilik.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withTrashed();
    }

    /**
     * Relasi ke admin yang menyetujui.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    /**
     * Apakah HP dalam status disetujui (Approved).
     */
    public function isApproved(): bool
    {
        return $this->status === PhoneStatus::APPROVED;
    }

    /**
     * Apakah HP dalam status menunggu persetujuan (Pending).
     */
    public function isPending(): bool
    {
        return $this->status === PhoneStatus::PENDING;
    }

    /**
     * Apakah HP dalam status ditolak (Rejected).
     */
    public function isRejected(): bool
    {
        return $this->status === PhoneStatus::REJECTED;
    }

    /**
     * Apakah izin HP dicabut (Revoked).
     */
    public function isRevoked(): bool
    {
        return $this->status === PhoneStatus::REVOKED;
    }

    /**
     * Apakah HP aktif dan diizinkan scan di P2U.
     * Syarat: status APPROVED dan pegawai pemilik masih berstatus aktif.
     */
    public function isActiveForScan(): bool
    {
        return $this->isApproved() && $this->employee && $this->employee->is_active;
    }

    /**
     * Format nama perangkat lengkap, misal: "Samsung Galaxy S23 (Hitam)".
     */
    public function getDeviceNameAttribute(): string
    {
        return "{$this->brand} {$this->model}" . ($this->color ? " ({$this->color})" : '');
    }

    /**
     * Bangkitkan token QR acak aman bertaraf kriptografis berawalan 'SIPANDA-' (atau fallback 'SPION-').
     */
    public static function generateUniqueToken(): string
    {
        $prefix = (string) config('sipanda.qr_prefix', config('spion.qr_prefix', 'SIPANDA-'));

        do {
            // Gunakan format SIPANDA- (atau prefiks terkonfigurasi) diikuti 16 karakter acak alfanumerik huruf besar (kriptografis)
            $token = $prefix . strtoupper(Str::random(16));
        } while (static::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }

    /**
     * Label gabungan merek dan model perangkat.
     */
    public function getBrandModelAttribute(): string
    {
        return trim("{$this->brand} {$this->model}");
    }

    /**
     * Scope: Hanya HP yang disetujui.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', PhoneStatus::APPROVED->value);
    }

    /**
     * Scope: Hanya HP yang menunggu persetujuan.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PhoneStatus::PENDING->value);
    }

    /**
     * Scope: Pencarian merek, model, warna, nomor token, IMEI, atau nama/NIP pegawai.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term) {
            $q->where('brand', 'like', "%{$term}%")
              ->orWhere('model', 'like', "%{$term}%")
              ->orWhere('color', 'like', "%{$term}%")
              ->orWhere('qr_token', 'like', "%{$term}%")
              ->orWhere('imei', 'like', "%{$term}%")
              ->orWhereHas('employee', function (Builder $empQuery) use ($term) {
                  $empQuery->where('full_name', 'like', "%{$term}%")
                           ->orWhere('nip', 'like', "%{$term}%");
              });
        });
    }

    /**
     * Scope: Filter berdasarkan status.
     */
    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }
}
