<?php
use App\Core\Config;
use App\Core\Lang;
use App\Core\Security;

$meta = $meta ?? [];
$lang = Lang::current();
$title = ($meta['title'] ?? 'Job Ikigai') . (str_contains($meta['title'] ?? '', 'Job Ikigai') ? '' : ' · Job Ikigai');
$desc = $meta['description'] ?? t('home.meta_description');
$canonical = $meta['canonical'] ?? null;
$image = $meta['image'] ?? rtrim((string) Config::get('base_url'), '/') . base_path() . '/assets/img/share-' . $lang . '.png';
$alts = [];
if (!empty($meta['alternates'])) {
    foreach (Config::get('langs', ['cs']) as $l) {
        $alts[$l] = abs_url($currentPath ?? '/', $l);
    }
} elseif (!empty($meta['translations'])) {
    $alts = [$lang => $canonical] + $meta['translations'];
}
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="czech-this-verify" content="29f96780157b678fdb3626a36ec4ff8d">
<?php if (($ctrReport ?? true) && !preg_match('#^/(overeni|nove-heslo)/|^/prihlaseni/google#', $currentPath ?? '')): // never send secret tokens in URLs to the report ?><script defer src="https://report.czech-this.com/ctr.js" data-site="CkGrhovSZjXH"></script>
<?php endif; ?>
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($meta['robots'])): ?><meta name="robots" content="<?= e($meta['robots']) ?>">
<?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>
<?php foreach ($alts as $l => $href): ?><link rel="alternate" hreflang="<?= e($l) ?>" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php if (isset($alts[Config::get('default_lang', 'cs')])): ?><link rel="alternate" hreflang="x-default" href="<?= e($alts[Config::get('default_lang', 'cs')]) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:title" content="<?= e($meta['title'] ?? 'Job Ikigai') ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if ($canonical): ?><meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<meta property="og:image" content="<?= e($image) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="<?= $lang === 'cs' ? 'cs_CZ' : 'en_GB' ?>">
<meta property="og:site_name" content="Job Ikigai · Czech Th!s">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($meta['title'] ?? 'Job Ikigai') ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($image) ?>">
<meta name="theme-color" content="#f6f2ea">
<link rel="icon" href="<?= e(base_path()) ?>/assets/img/favicon.ico" sizes="32x32">
<link rel="icon" href="<?= e(base_path()) ?>/assets/img/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(base_path()) ?>/assets/img/apple-touch-icon.png">
<link rel="manifest" href="<?= e(base_path()) ?>/manifest.webmanifest">
<?php if (!empty($meta['rss'])): ?><link rel="alternate" type="application/rss+xml" title="Job Ikigai blog" href="<?= e(url('/blog/feed.xml')) ?>">
<?php endif; ?>
<link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/bricolage-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/outfit-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.min.css')) ?>">
<?php foreach ($cssBundles ?? [] as $bundle): ?><link rel="stylesheet" href="<?= e(asset('css/' . $bundle . '.min.css')) ?>">
<?php endforeach; ?>
<script src="<?= e(asset('js/app.min.js')) ?>" defer></script>
<?php if (!empty($jsonLd)): ?><script type="application/ld+json" nonce="<?= e(Security::nonce()) ?>"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
