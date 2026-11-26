<?php

/**
 * Vercel entry point (vercel-php runtime).
 * Vercel functions have a read-only disk except /tmp, so:
 *  - Laravel's storage folder lives in /tmp/storage (see bootstrap/app.php)
 *  - In DEMO_MODE the pre-built SQLite demo database is copied to /tmp on cold start.
 */
if (! getenv('APP_KEY')) {
    // Demo convenience: no APP_KEY set in Vercel → derive a stable key from this
    // project's private ID (not in the repository). For real data, set your own APP_KEY.
    $seed = getenv('VERCEL_PROJECT_ID');
    if ($seed && filter_var(getenv('DEMO_MODE'), FILTER_VALIDATE_BOOLEAN)) {
        $key = 'base64:'.base64_encode(hash('sha256', 'school-management-demo|'.$seed.'|'.getenv('VERCEL_GIT_REPO_ID'), true));
        putenv("APP_KEY=$key");
        $_ENV['APP_KEY'] = $_SERVER['APP_KEY'] = $key;
    } else {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<h2 style="font-family:sans-serif">APP_KEY មិនទាន់កំណត់</h2><p style="font-family:sans-serif">Vercel → Project → Settings → Environment Variables → បន្ថែម <b>APP_KEY</b> (មើល DEPLOY-VERCEL.md) រួច Redeploy។</p>';
        exit;
    }
}

$db = getenv('DB_DATABASE') ?: '/tmp/demo.sqlite';
if ((getenv('DB_CONNECTION') ?: 'sqlite') === 'sqlite' && ! is_file($db)) {
    @copy(__DIR__.'/../database/demo/demo.sqlite', $db);
}

// Boot Laravel directly (public/index.php is excluded from the Vercel upload so
// it can never be served as a static file — see .vercelignore)
define('LARAVEL_START', microtime(true));
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->handleRequest(Illuminate\Http\Request::capture());
