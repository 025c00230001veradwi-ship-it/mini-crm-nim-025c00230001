<?php

namespace App\Enums;

/** Tipe kontak (Slide 3: contact_type Individual / Company). */
enum ContactType: string
{
    case Individual = 'Individual';
    case Company = 'Company';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individu / Perorangan',
            self::Company => 'Perusahaan / Badan Hukum',
        };
    }

    /**
     * Pemetaan pasangan value => label untuk dropdown form HTML.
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
