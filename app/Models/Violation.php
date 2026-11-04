<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Violation extends Model
{
    use HasFactory;

    protected $table = 'violations';

    protected $fillable = [
        'phone_log_id',
        'employee_id',
        'phone_id',
        'type',
        'description',
        'status',
        'handled_by',
        'handled_at',
        'notes',
        'handled_note',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function phoneLog(): BelongsTo
    {
        return $this->belongsTo(PhoneLog::class, 'phone_log_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withTrashed();
    }

    public function phone(): BelongsTo
    {
        return $this->belongsTo(Phone::class, 'phone_id')->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isHandled(): bool
    {
        return $this->status === 'handled';
    }

    public function getHandledNoteAttribute($value): ?string
    {
        return $value ?? $this->attributes['notes'] ?? null;
    }
}
