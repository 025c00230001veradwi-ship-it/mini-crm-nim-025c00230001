<?php

namespace App\Enums;

/** Status kontak (Slide 3: lifecycle_status Prospect / Customer). */
enum LifecycleStatus: string
{
    case Prospect = 'Prospect';
    case Customer = 'Customer';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Label ramah pengguna untuk penayangan antarmuka (UI). */
    public function label(): string
    {
        return match ($this) {
            self::Prospect => 'Prospek / Calon Pelanggan',
            self::Customer => 'Pelanggan / Konsumen Aktif',
        };
    }

    /**
     * Pemetaan pasangan [value => label] untuk elemen dropdown HTML.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            self::values(),
            array_map(fn (self $case) => $case->label(), self::cases())
        );
    }
}
