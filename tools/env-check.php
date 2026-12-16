<?php
// Temporary server check. Set KEY below, upload as /job/env-check.php,
// open https://czech-this.com/job/env-check.php?key=YOUR_KEY and DELETE the file right after.
declare(strict_types=1);

const KEY = '';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
if (KEY === '' || !hash_equals(KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit;
}

$need = [
    'pdo_mysql' => 'database',
    'mbstring' => 'UTF-8 strings',
    'openssl' => 'web push, encryption',
    'sodium' => 'encryption of sensitive fields',
    'curl' => 'OpenAI and job APIs',
    'json' => 'JSON',
    'fileinfo' => 'upload type detection',
    'gd' => 'image resizing (or imagick)',
    'imagick' => 'image resizing (alternative to gd)',
    'intl' => 'optional: date/currency formatting, slugs',
    'gmp' => 'optional: faster web push signing',
    'zip' => 'optional: exports',
    'dom' => 'PDF generation',
];

echo "PHP " . PHP_VERSION . ' (' . PHP_SAPI . ")\n\n";
foreach ($need as $ext => $why) {
    printf("%-10s %-4s %s\n", $ext, extension_loaded($ext) ? 'OK' : '--', $why);
}
echo "\nWebP in GD: " . (function_exists('imagewebp') ? 'yes' : 'no');
echo "\nAVIF in GD: " . (function_exists('imageavif') ? 'yes' : 'no');
echo "\nArgon2id:   " . (defined('PASSWORD_ARGON2ID') ? 'yes' : 'no');
foreach (['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size', 'allow_url_fopen'] as $k) {
    printf("\n%-20s %s", $k, ini_get($k));
}
echo "\nmail(): " . (function_exists('mail') ? 'available' : 'missing');
echo "\nHTTPS: " . ((($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') ? 'yes' : 'no / behind proxy');
echo "\nServer: " . ($_SERVER['SERVER_SOFTWARE'] ?? '?');
echo "\nmod_rewrite: " . (function_exists('apache_get_modules') ? (in_array('mod_rewrite', apache_get_modules(), true) ? 'yes' : 'no') : 'unknown (FPM)');
echo "\n\nDelete this file now.\n";
