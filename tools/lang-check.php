<?php
// Usage: php tools/lang-check.php – fails when cs and en do not have the same keys.
define('ROOT', dirname(__DIR__));
function load(string $l): array
{
    $s = require ROOT . "/lang/$l.php";
    foreach (glob(ROOT . "/lang/$l/*.php") ?: [] as $p) {
        $part = require $p;
        foreach (array_intersect_key($part, $s) as $k => $_) {
            echo "duplicate key in $p: $k\n";
        }
        $s += $part;
    }
    return $s;
}
$cs = load('cs');
$en = load('en');
$a = array_diff_key($cs, $en);
$b = array_diff_key($en, $cs);
foreach ($a as $k => $_) echo "missing in en: $k\n";
foreach ($b as $k => $_) echo "missing in cs: $k\n";
echo count($cs) . " keys, " . (count($a) + count($b)) . " mismatches\n";
exit($a || $b ? 1 : 0);
