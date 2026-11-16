<?php

namespace App\Models;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PhoneLog extends Model
{
    use HasFactory;

    protected $table = 'phone_logs';

    /**
     * Sesuai aturan bisnis Bagian 5 & CONVENTIONS Bagian 3:
     * Log bersifat append-only dan immutable (tidak boleh diubah atau dihapus).
     */
    protected $fillable = [
        'phone_id',
        'employee_id',
        'raw_token',
        'direction',
        'scanned_at',
        'scanned_date',
        'scanned_hour',
        'scanned_by',
        'post',
        'inspection_result',
        'notes',
        'anomaly_type',
        'validation_id',
    ];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'inspection_result' => InspectionResult::class,
            'anomaly_type' => AnomalyType::class,
            'scanned_at' => 'datetime',
            'scanned_hour' => 'integer',
        ];
    }

    /**
     * Pastikan scanned_at selalu tersimpan dalam format standar zona waktu sistem
     * dan otomatis mengisi kolom turunan scanned_date serta scanned_hour.
     */
    public function setScannedAtAttribute($value): void
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        if ($value instanceof \DateTimeInterface) {
            $carbon = Carbon::instance($value)->setTimezone($tz);
        } elseif (!empty($value)) {
            $carbon = Carbon::parse($value)->setTimezone($tz);
        } else {
            $carbon = now($tz);
        }

        $this->attributes['scanned_at'] = $carbon->format('Y-m-d H:i:s');
        $this->attributes['scanned_date'] = $carbon->toDateString();
        $this->attributes['scanned_hour'] = (int) $carbon->format('H');
    }

    /**
     * Fallback pengisian kolom turunan scanned_date dan scanned_hour saat insert.
     */
    protected static function booted(): void
    {
        static::creating(function (PhoneLog $log) {
            if (empty($log->scanned_date) || $log->scanned_hour === null) {
                $tz = config('app.timezone', 'Asia/Makassar');
                $raw = $log->getAttribute('scanned_at');
                if ($raw instanceof \DateTimeInterface) {
                    $carbon = Carbon::instance($raw)->setTimezone($tz);
                } elseif (!empty($raw)) {
                    $carbon = Carbon::parse($raw)->setTimezone($tz);
                } else {
                    $carbon = now($tz);
                }

                if (empty($log->scanned_date)) {
                    $log->scanned_date = $carbon->toDateString();
                }

                if ($log->scanned_hour === null) {
                    $log->scanned_hour = (int) $carbon->format('H');
                }
            }
        });
    }

    public function phone(): BelongsTo
    {
        return $this->belongsTo(Phone::class, 'phone_id')->withTrashed();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withTrashed();
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by')->withTrashed();
    }

    /**
     * Nama petugas pemindai yang aman terhadap status soft delete (diarsipkan).
     */
    public function getScannerNameAttribute(): string
    {
        if (! $this->scanner) {
            return 'Sistem Otomatis';
        }

        return $this->scanner->trashed() ? "{$this->scanner->name} (diarsipkan)" : $this->scanner->name;
    }

    public function validation(): BelongsTo
    {
        return $this->belongsTo(DailyValidation::class, 'validation_id');
    }

    public function violation(): HasOne
    {
        return $this->hasOne(Violation::class, 'phone_log_id');
    }

    public function hasAnomaly(): bool
    {
        return !is_null($this->anomaly_type);
    }

    public function isFlagged(): bool
    {
        return $this->inspection_result === InspectionResult::FLAGGED;
    }

    /**
     * Apakah log pemindaian ini berada pada tanggal yang telah divalidasi dan dikunci oleh Ka.KPLP.
     */
    public function isLocked(): bool
    {
        if ($this->validation_id) {
            return $this->validation?->isValidated() ?? false;
        }

        if (!$this->scanned_at) {
            return false;
        }

        return DailyValidation::whereDate('date', $this->scanned_at->toDateString())
            ->where('status', \App\Enums\ValidationStatus::VALIDATED->value)
            ->exists();
    }

    /**
     * Scope: Pencarian teks berdasarkan nama pegawai, NIP, merek/model HP, token QR, atau catatan.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term) {
            $q->where('raw_token', 'like', "%{$term}%")
              ->orWhere('notes', 'like', "%{$term}%")
              ->orWhereHas('employee', function (Builder $empQuery) use ($term) {
                  $empQuery->where('full_name', 'like', "%{$term}%")
                           ->orWhere('nip', 'like', "%{$term}%");
              })
              ->orWhereHas('phone', function (Builder $phoneQuery) use ($term) {
                  $phoneQuery->where('brand', 'like', "%{$term}%")
                             ->orWhere('model', 'like', "%{$term}%");
              });
        });
    }

    /**
     * Scope: Filter berdasarkan arah (IN / OUT).
     */
    public function scopeDirection(Builder $query, ?string $direction): Builder
    {
        if (empty($direction)) {
            return $query;
        }

        return $query->where('direction', $direction);
    }

    /**
     * Scope: Filter berdasarkan jenis anomali.
     */
    public function scopeAnomaly(Builder $query, ?string $anomaly): Builder
    {
        if (empty($anomaly)) {
            return $query;
        }

        if ($anomaly === 'NONE') {
            return $query->whereNull('anomaly_type');
        }

        if ($anomaly === 'ANY') {
            return $query->whereNotNull('anomaly_type');
        }

        return $query->where('anomaly_type', $anomaly);
    }

    /**
     * Scope: Filter berdasarkan tanggal scan.
     */
    public function scopeDateRange(Builder $query, ?string $startDate, ?string $endDate): Builder
    {
        if (!empty($startDate)) {
            $query->whereDate('scanned_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('scanned_at', '<=', $endDate);
        }

        return $query;
    }
}
