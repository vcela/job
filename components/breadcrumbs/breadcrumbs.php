<?php
// Trail built from the current path: home, known section, current page. Pass 'items' to override.
use App\Core\Security;

$path = rtrim($props['path'] ?? '/', '/') ?: '/';
$current = trim((string) ($props['current'] ?? ''));
$app = str_starts_with($path, '/app');
if ($path === '/' || $path === '/app' || $current === '') {
    return;
}
$sections = ['blog' => 'nav.blog', 'ai-radar' => 'nav.radar', 'relokace' => 'nav.relocate'];
$items = [[t('crumbs.home'), '/']];
$parts = explode('/', trim($path, '/'));
if ($app) {
    $items[] = [t('appnav.overview'), '/app'];
    array_shift($parts);
}
if (count($parts) > 1 && isset($sections[$parts[0]])) {
    $items[] = [t($sections[$parts[0]]), '/' . $parts[0]];
}
$items[] = [$current, null];

$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
foreach ($items as $i => [$label, $href]) {
    $ld['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label] + ($href !== null ? ['item' => abs_url($href)] : []);
}
?>
<nav class="breadcrumbs<?= $app ? ' breadcrumbs--app' : '' ?>" aria-label="<?= e(t('crumbs.label')) ?>">
  <ol class="breadcrumbs__list">
    <?php foreach ($items as [$label, $href]): ?>
    <li class="breadcrumbs__item"><?php if ($href !== null): ?><a class="breadcrumbs__link" href="<?= e(url($href)) ?>"><?= e($label) ?></a><?php else: ?><span class="breadcrumbs__current" aria-current="page"><?= e($label) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
</nav>
<?php if (!$app): ?><script type="application/ld+json" nonce="<?= e(Security::nonce()) ?>"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?>
