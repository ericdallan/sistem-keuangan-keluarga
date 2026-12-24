<?php

// Ensure writable temporary directories exist on Vercel's read-only filesystem
$tmpDirs = [
    '/tmp/views',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Create ephemeral SQLite file on cold start when configured for Demo Mode
if (getenv('DB_CONNECTION') === 'sqlite' && getenv('DB_DATABASE') === '/tmp/database.sqlite') {
    if (! file_exists('/tmp/database.sqlite')) {
        @touch('/tmp/database.sqlite');
    }
}

require __DIR__ . '/../public/index.php';
