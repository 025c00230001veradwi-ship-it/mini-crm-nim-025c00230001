<?php

// Pastikan direktori cache Blade di /tmp tersedia pada lingkungan serverless Vercel yang read-only.
$compiledViewPath = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';
if (str_starts_with($compiledViewPath, '/tmp') && ! is_dir($compiledViewPath)) {
    mkdir($compiledViewPath, 0755, true);
}

require __DIR__.'/../public/index.php';
