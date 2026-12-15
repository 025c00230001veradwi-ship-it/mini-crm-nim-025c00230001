<?php

namespace App\Enums;

/** Status akun (Slide 3: account_status aktif / nonaktif). */
enum AccountStatus: string
{
    case Active = 'aktif';
    case Inactive = 'nonaktif';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
