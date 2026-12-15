<?php

namespace App\Enums;

/** Prioritas lead (Slide 3: priority Low / Medium / High). */
enum Priority: string
{
    case Low = 'Low';
    case Medium = 'Medium';
    case High = 'High';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Label ramah pengguna untuk penayangan antarmuka (UI). */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Rendah',
            self::Medium => 'Sedang',
            self::High => 'Tinggi / Mendesak',
        };
    }

    /** Memeriksa apakah prioritas tergolong tinggi. */
    public function isHigh(): bool
    {
        return $this === self::High;
    }

    /**
     * Pemetaan pasangan [value => label] untuk dropdown HTML.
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
