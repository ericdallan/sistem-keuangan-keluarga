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

// Copy pre-migrated & pre-seeded SQLite demo database to /tmp on cold start
if (getenv('DB_CONNECTION') === 'sqlite' && getenv('DB_DATABASE') === '/tmp/database.sqlite') {
    if (! file_exists('/tmp/database.sqlite') || filesize('/tmp/database.sqlite') === 0) {
        $seedDb = __DIR__ . '/../database/demo.sqlite';
        if (file_exists($seedDb)) {
            @copy($seedDb, '/tmp/database.sqlite');
        } else {
            @touch('/tmp/database.sqlite');
        }
    }
}

require __DIR__ . '/../public/index.php';
