<?php

namespace App\Models\Concerns;

use App\Services\Audit\AuditLogger;

/** Mencatat pembuatan, perubahan, dan penghapusan model ke audit_logs. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => app(AuditLogger::class)->created($model));
        static::updated(fn ($model) => app(AuditLogger::class)->updated($model));
        static::deleted(fn ($model) => app(AuditLogger::class)->deleted($model));
    }

    /** Label singkat yang mudah dibaca di halaman audit. */
    public function auditLabel(): string
    {
        $kode = $this->getAttribute('lead_code') ?? $this->getAttribute('contact_code');
        $nama = $this->getAttribute('name');

        if ($kode !== null && $nama !== null && $nama !== '') {
            return $kode.' ('.$nama.')';
        }

        return (string) ($kode ?? $nama ?? '#'.$this->getKey());
    }
}
