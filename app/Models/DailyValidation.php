<?php

namespace App\Models;

use App\Enums\ValidationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyValidation extends Model
{
    use HasFactory;

    protected $table = 'daily_validations';

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     */
    protected $fillable = [
        'date',
        'validated_by',
        'status',
        'notes',
        'validated_at',
    ];

    /**
     * Atribut yang dikonversi tipe datanya (casts).
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => ValidationStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke akun validator (Ka.KPLP / Super Admin).
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by')->withTrashed();
    }

    /**
     * Nama validator yang aman terhadap status soft delete (diarsipkan).
     */
    public function getValidatorNameAttribute(): string
    {
        if (! $this->validator) {
            return '-';
        }

        return $this->validator->trashed() ? "{$this->validator->name} (diarsipkan)" : $this->validator->name;
    }

    /**
     * Relasi ke seluruh data log pemindaian pada tanggal terkait.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(PhoneLog::class, 'validation_id');
    }

    /**
     * Apakah data rekapitulasi harian telah disetujui/divalidasi.
     */
    public function isValidated(): bool
    {
        return $this->status === ValidationStatus::VALIDATED;
    }

    /**
     * Apakah status masih menunggu validasi dari Ka.KPLP.
     */
    public function isPending(): bool
    {
        return $this->status === ValidationStatus::PENDING;
    }

    /**
     * Apakah data rekapitulasi harian ditolak oleh Ka.KPLP.
     */
    public function isRejected(): bool
    {
        return $this->status === ValidationStatus::REJECTED;
    }

    /**
     * Apakah seluruh log pada tanggal terkait berstatus terkunci permanen.
     */
    public function isLocked(): bool
    {
        return $this->isValidated();
    }

    /**
     * Scope: Filter berdasarkan status validasi.
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (empty($status) || $status === 'ALL') {
            return $query;
        }

        return $query->where('status', $status);
    }
}
