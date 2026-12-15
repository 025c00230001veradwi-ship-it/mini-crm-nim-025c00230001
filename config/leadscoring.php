<?php

/*
| Konfigurasi Skor Lead berbasis aturan PHP (lihat RuleBasedLeadScorer).
| Tidak memakai layanan eksternal; hasilnya deterministik.
*/
return [
    // false = tombol dan perintah skor tidak dapat dipakai.
    'enabled' => (bool) env('LEAD_SCORING_ENABLED', true),
];
