<?php

// Only creates missing local files. Never replaces a key, .env or database.
chdir(dirname(__DIR__));
if (! is_file('.env')) {
    if (! copy('.env.example', '.env')) {
        exit(1);
    }
}

$env = file_get_contents('.env');
if ($env === false) {
    exit(1);
}
if (getenv('APP_KEY') && preg_match('/^APP_KEY=[ \t]*$/m', str_replace("\r", '', $env))) {
    fwrite(STDERR, "APP_KEY sudah diatur oleh lingkungan. Periksa konfigurasi lokal sebelum melanjutkan.\n");
    exit(1);
}
if (preg_match('/^APP_KEY=[ \t]*$/m', str_replace("\r", '', $env))) {
    passthru(escapeshellarg(PHP_BINARY).' artisan key:generate', $status);
    if ($status !== 0) {
        exit($status);
    }
} elseif (! preg_match('/^APP_KEY=.+/m', $env)) {
    fwrite(STDERR, "Periksa APP_KEY di .env. Kunci lama tidak diubah.\n");
    exit(1);
}
if (! file_exists('database/database.sqlite') && ! touch('database/database.sqlite')) {
    exit(1);
}
