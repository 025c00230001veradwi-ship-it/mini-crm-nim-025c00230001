<?php

namespace App\Enums;

/** Peran pengguna (Slide 2: Admin dan Sales). */
enum Role: string
{
    case Admin = 'admin';
    case Sales = 'sales';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Label ramah pengguna untuk penayangan antarmuka (UI). */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator System',
            self::Sales => 'Staf Penjualan / Sales',
        };
    }

    /** Memeriksa apakah peran bertipe Admin. */
    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    /**
     * Pemetaan pasangan [value => label] untuk dropdown form HTML.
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
