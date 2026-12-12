<?php

namespace App\Models;

use App\Enums\ValidationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * Relasi ke akun validator (Kasubsi Keamanan / Admin).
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
        return $this->validator?->display_name ?? '-';
    }

    /**
     * Apakah data rekapitulasi harian telah disetujui/divalidasi.
     */
    public function isValidated(): bool
    {
        return $this->status === ValidationStatus::VALIDATED;
    }

    /**
     * Apakah data rekapitulasi harian ditolak oleh Kasubsi Keamanan.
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
}
