<?php
// PHP's development server only. Production uses public/ as its document root.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/(assets/[\w.-]+\.(js|css)|icon\.svg|manifest\.webmanifest|robots\.txt)$~D', $path)
    && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
