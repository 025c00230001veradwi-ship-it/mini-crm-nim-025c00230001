<?php

namespace App\Enums;

/** Kanal follow-up (Slide 3: channel Phone / WhatsApp / Email / Meeting). */
enum FollowUpChannel: string
{
    case Phone = 'Phone';
    case WhatsApp = 'WhatsApp';
    case Email = 'Email';
    case Meeting = 'Meeting';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Label ramah pengguna untuk tampilan UI. */
    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Panggilan Telepon',
            self::WhatsApp => 'WhatsApp (WA)',
            self::Email => 'Surat Elektronik (Email)',
            self::Meeting => 'Pertemuan / Tatap Muka',
        };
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
