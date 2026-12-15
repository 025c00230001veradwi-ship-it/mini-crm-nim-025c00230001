<?php

namespace App\Services\LeadScoring;

/** Hasil Skor Lead berbasis aturan: poin 0 sampai 100 beserta versi aturannya. */
final readonly class LeadScore
{
    public function __construct(
        public int $points,
        public string $version = 'rules-v1',
    ) {}
}
