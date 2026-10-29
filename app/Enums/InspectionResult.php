<?php

namespace App\Enums;

enum InspectionResult: string
{
    case OK = 'OK';
    case FLAGGED = 'FLAGGED';

    public function label(): string
    {
        return match ($this) {
            self::OK => 'Sesuai (Lolos)',
            self::FLAGGED => 'Ditandai / Bermasalah',
        };
    }
}
