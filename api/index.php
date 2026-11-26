<?php

/**
 * Vercel entry point (vercel-php runtime).
 * Vercel functions have a read-only disk except /tmp, so:
 *  - Laravel's storage folder lives in /tmp/storage (see bootstrap/app.php)
 *  - In DEMO_MODE the pre-built SQLite demo database is copied to /tmp on cold start.
 */
if (! getenv('APP_KEY')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h2 style="font-family:sans-serif">APP_KEY មិនទាន់កំណត់</h2><p style="font-family:sans-serif">Vercel → Project → Settings → Environment Variables → បន្ថែម <b>APP_KEY</b> (មើល DEPLOY-VERCEL.md) រួច Redeploy។</p>';
    exit;
}

$db = getenv('DB_DATABASE') ?: '/tmp/demo.sqlite';
if ((getenv('DB_CONNECTION') ?: 'sqlite') === 'sqlite' && ! is_file($db)) {
    @copy(__DIR__.'/../database/demo/demo.sqlite', $db);
}

require __DIR__.'/../public/index.php';
