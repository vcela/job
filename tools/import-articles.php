<?php
// Usage: php tools/import-articles.php – imports content/blog/*.json as drafts (same as the button in Admin → Články).
require dirname(__DIR__) . '/lib/bootstrap.php';
$r = App\Repos\ArticleImport::run(null);
echo "added {$r['added']}, skipped {$r['skipped']}\n";
