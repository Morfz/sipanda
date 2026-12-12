<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Employee extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public const DEFAULT_UNITS = ['KPLP', 'Kamtib', 'Binadik', 'Giatja', 'Tata Usaha'];

    /**
     * Tabel yang diasosiasikan dengan model pegawai.
     *
     * @var string
     */
    protected $table = 'employees';

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nip',
        'full_name',
        'position',
        'unit',
        'phone_number',
        'photo_path',
        'is_active',
    ];

    /**
     * Atribut yang dikonversi tipe datanya (casts).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Konfigurasi pencatatan log aktivitas (Spatie Activitylog).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'nip',
                'full_name',
                'position',
                'unit',
                'phone_number',
                'photo_path',
                'is_active',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('employees')
            ->setDescriptionForEvent(fn (string $eventName) => "Data pegawai '{$this->full_name}' ({$this->nip}) telah di-{$eventName}");
    }

    /**
     * Relasi ke data handphone terdaftar (Sprint 3).
     */
    public function phones(): HasMany
    {
        return $this->hasMany(Phone::class, 'employee_id');
    }

    /**
     * URL foto pegawai terotorisasi (disk private) atau null jika tidak ada.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if ($this->photo_path) {
            return route('employees.photo', $this);
        }

        return null;
    }

    /**
     * Alias nama pegawai untuk kompatibilitas.
     */
    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    /**
     * Inisial nama pegawai (misal: "Ahmad Dahlan" -> "AD").
     */
    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->full_name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
        }

        return $initials ?: 'P';
    }

    /**
     * Scope: Hanya pegawai yang aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Pencarian berdasarkan Nama Lengkap atau NIP.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term) {
            $q->where('full_name', 'like', "%{$term}%")
              ->orWhere('nip', 'like', "%{$term}%");
        });
    }

    /**
     * Scope: Filter berdasarkan Unit / Bagian / Seksi.
     */
    public function scopeUnit(Builder $query, ?string $unit): Builder
    {
        if (empty($unit)) {
            return $query;
        }

        return $query->where('unit', $unit);
    }
}
