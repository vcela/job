<?php
// Usage: php tools/import-articles.php – imports and publishes content/blog/*.json (same as the button in Admin → Články).
require dirname(__DIR__) . '/lib/bootstrap.php';
$r = App\Repos\ArticleImport::run(null);
echo "published {$r['published']} (new {$r['added']}), unchanged {$r['skipped']}\n";
