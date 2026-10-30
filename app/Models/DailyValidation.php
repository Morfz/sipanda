<?php

namespace App\Models;

use App\Enums\ValidationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyValidation extends Model
{
    use HasFactory;

    protected $table = 'daily_validations';

    protected $fillable = [
        'date',
        'validated_by',
        'status',
        'notes',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => ValidationStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PhoneLog::class, 'validation_id');
    }

    public function isValidated(): bool
    {
        return $this->status === ValidationStatus::VALIDATED;
    }
}
