<?php

namespace App\Enums;

enum AnomalyType: string
{
    case UNKNOWN_QR = 'UNKNOWN_QR';
    case INACTIVE_PHONE = 'INACTIVE_PHONE';
    case DOUBLE_SCAN = 'DOUBLE_SCAN';
    case STILL_INSIDE = 'STILL_INSIDE';
    case OVER_LIMIT = 'OVER_LIMIT';
    case MANUAL_FLAG = 'MANUAL_FLAG';

    public function label(): string
    {
        return match ($this) {
            self::UNKNOWN_QR => 'QR Tidak Dikenal',
            self::INACTIVE_PHONE => 'HP Belum Disetujui / Dicabut',
            self::DOUBLE_SCAN => 'Pemindaian Ganda Terlalu Cepat (<10 detik)',
            self::STILL_INSIDE => 'HP Masih Tercatat di Dalam',
            self::OVER_LIMIT => 'Melebihi Kuota Maksimal HP',
            self::MANUAL_FLAG => 'Tandai Manual oleh Petugas P2U',
        };
    }
}
