<?php

namespace App\Enums;

enum Direction: string
{
    case IN = 'IN';
    case OUT = 'OUT';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'Masuk',
            self::OUT => 'Keluar',
        };
    }
}
