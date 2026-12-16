<?php
// Local dev server emulating .htaccess: run from the folder ABOVE job/:
//   php -S localhost:8000 job/tools/dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if (preg_match('#^/job/(assets|uploads)/|^/job/(sw\.js|manifest\.webmanifest)$#', $path) && is_file($file)) {
    if (str_ends_with($path, '.webmanifest')) {
        header('Content-Type: application/manifest+json');
        readfile($file);
        return true;
    }
    return false;
}
if (!str_starts_with($path, '/job')) {
    header('Location: /job/');
    return true;
}
require __DIR__ . '/../index.php';
