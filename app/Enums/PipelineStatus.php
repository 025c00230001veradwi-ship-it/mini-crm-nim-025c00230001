<?php

namespace App\Enums;

/** Tahapan pipeline lead (Slide 3: pipeline_status). */
enum PipelineStatus: string
{
    case New = 'New';
    case Contacted = 'Contacted';
    case Qualified = 'Qualified';
    case Won = 'Won';
    case Lost = 'Lost';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Lead aktif masih berjalan; Won dan Lost sudah ditutup. */
    public function isActive(): bool
    {
        return in_array($this, [self::New, self::Contacted, self::Qualified], true);
    }

    /** Kebalikan dari isActive(): Lead sudah selesai (Won / Lost). */
    public function isClosed(): bool
    {
        return ! $this->isActive();
    }

    /** Label ramah pengguna untuk tampilan antarmuka (UI). */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Lead Baru (New)',
            self::Contacted => 'Sudah Dihubungi (Contacted)',
            self::Qualified => 'Terkualifikasi (Qualified)',
            self::Won => 'Berhasil Closing (Won)',
            self::Lost => 'Gagal / Batal (Lost)',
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
