<?php

namespace App\Enums;

/** Segmentasi customer pada modul referensi: Regular, Prioritas, VIP. */
enum ContactSegment: string
{
    case Regular = 'Regular';
    case Prioritas = 'Prioritas';
    case VIP = 'VIP';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
