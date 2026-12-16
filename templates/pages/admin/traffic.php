<?php
use App\Stats\Report;
use App\Stats\Stats;

/** @var Report $report */
$c = $report->kpis(false);
$p = $report->canCompare() ? $report->kpis(true) : null;

$num = static fn (float|int $v, int $decimals = 0): string => number_format((float) $v, $decimals, ',', "\u{00A0}");
$date = static fn (string $d, string $format = 'j. n. Y'): string => date($format, strtotime($d));
$duration = static fn (float $s): string => $s >= 60 ? sprintf('%d min %02d s', intdiv((int) round($s), 60), (int) round($s) % 60) : sprintf('%d s', (int) round($s));
$delta = static function (string $key, bool $lowerIsBetter = false) use ($c, $p, $num): string {
    if ($p === null || $p[$key] <= 0) {
        return '';
    }
    $change = ($c[$key] - $p[$key]) / $p[$key] * 100;
    $class = abs($change) < 0.5 ? '' : ((($change > 0) !== $lowerIsBetter) ? ' traffic-kpi__delta--up' : ' traffic-kpi__delta--down');
    return '<span class="traffic-kpi__delta' . $class . '">' . ($change >= 0 ? '+' : '−') . $num(abs($change), abs($change) < 10 ? 1 : 0) . '&nbsp;%<span class="visually-hidden"> proti předchozímu období</span></span>';
};

// intl is not available on the hosting, so the most likely countries and languages are named here.
$countries = ['CZ' => 'Česko', 'SK' => 'Slovensko', 'DE' => 'Německo', 'AT' => 'Rakousko', 'CH' => 'Švýcarsko', 'IT' => 'Itálie', 'ES' => 'Španělsko', 'GB' => 'Spojené království', 'PL' => 'Polsko', 'HU' => 'Maďarsko', 'FR' => 'Francie', 'NL' => 'Nizozemsko', 'BE' => 'Belgie', 'IE' => 'Irsko', 'UA' => 'Ukrajina', 'US' => 'USA', 'CA' => 'Kanada'];
$languages = ['cs' => 'čeština', 'sk' => 'slovenština', 'en' => 'angličtina', 'de' => 'němčina', 'it' => 'italština', 'es' => 'španělština', 'pl' => 'polština', 'fr' => 'francouzština', 'uk' => 'ukrajinština', 'ru' => 'ruština', 'hu' => 'maďarština'];
$intl = class_exists(Locale::class);
$typeLabel = static fn (string $type): string => e(Stats::SOURCE_TYPES[$type] ?? $type);
$countryLabel = static fn (string $code): string => $code === '' ? 'Neznámá' : e($countries[$code] ?? (($intl ? Locale::getDisplayRegion('-' . $code, 'cs') : '') ?: $code));
$langLabel = static fn (string $code): string => $code === '' ? 'Neznámý' : e($languages[$code] ?? (($intl ? Locale::getDisplayLanguage($code, 'cs') : '') ?: $code));
$refusedLabel = static fn (string $reason): string => e(Stats::REFUSE_REASONS[$reason] ?? $reason);
$clickLabel = static function (string $value): string {
    [$type, $label] = explode(':', $value, 2);
    $kind = ['tel' => 'Telefon', 'mail' => 'E-mail', 'form' => 'Formulář', 'map' => 'Mapa', 'link' => 'Web', 'file' => 'Soubor'][$type] ?? $type;
    return '<span class="traffic-table__kind">' . e($kind) . '</span> ' . e(rawurldecode($label));
};

$table = static function (string $id, string $title, array $rows, array $cols, string $bar, ?callable $format = null, string $note = '', string $empty = 'Za toto období zatím nic.') use ($num): string {
    $max = $rows ? max(array_map(static fn (array $r): float => (float) $r[$bar], $rows)) : 0;
    $suffix = ['seconds' => ' s', 'bounce' => ' %', 'share' => ' %'];
    ob_start(); ?>
<section class="panel" aria-labelledby="<?= e($id) ?>">
  <h3 class="panel__title" id="<?= e($id) ?>"><?= e($title) ?></h3>
  <?php if ($note !== ''): ?><p class="traffic__note"><?= e($note) ?></p><?php endif; ?>
  <?php if (!$rows): ?>
  <p class="traffic__empty"><?= e($empty) ?></p>
  <?php else: ?>
  <div class="table-wrap">
  <table class="table traffic-table">
    <thead><tr><?php foreach ($cols as $key => $label): ?><th scope="col"<?= $key === 'name' ? '' : ' class="traffic-table__num"' ?>><?= e($label) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <?php foreach ($cols as $key => $label): ?>
        <?php if ($key === 'name'): ?>
        <th scope="row" class="traffic-table__name"><span class="traffic-table__label"><?= $format ? $format((string) $row['name']) : e($row['name']) ?></span><svg class="traffic-table__bar" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect width="<?= number_format($max > 0 ? (float) $row[$bar] / $max * 100 : 0, 1, '.', '') ?>" height="4"/></svg></th>
        <?php else: ?>
        <td class="traffic-table__num"><?= $row[$key] === null ? '–' : $num((float) $row[$key]) . ($suffix[$key] ?? '') ?></td>
        <?php endif; ?>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php
    return (string) ob_get_clean();
};

$points = $report->timeline();
$pointDate = static fn (array $pt): string => ($report->weekly ? 'Týden od ' : '') . $date($pt['date']);

// Visitors (area) and page views (line), drawn on the server without inline styles.
$chart = static function (array $points) use ($num, $date, $pointDate, $report): string {
    [$w, $h, $l, $r, $t, $b] = [960, 240, 44, 14, 14, 28];
    $max = max(4, ...array_column($points, 'visitors'), ...array_column($points, 'pageviews'));
    $exp = 10 ** floor(log10($max));
    foreach ([1, 2, 4, 6, 8, 10] as $m) {
        if ($m * $exp >= $max) {
            $max = $m * $exp;
            break;
        }
    }
    $last = count($points) - 1;
    $x = static fn (int $i): float => $l + ($w - $l - $r) * $i / max(1, $last);
    $y = static fn (float $v): float => $t + ($h - $t - $b) * (1 - $v / $max);
    $line = static fn (string $key): string => implode(' ', array_map(static fn (array $pt, int $i): string => sprintf('%.1F,%.1F', $x($i), $y($pt[$key])), $points, array_keys($points)));

    $svg = sprintf('<svg class="traffic-chart__svg" viewBox="0 0 %d %d" role="img" tabindex="0" aria-label="Návštěvníci a zobrazené stránky %s. Čísla jsou v tabulce pod grafem.">', $w, $h, $report->weekly ? 'po týdnech' : 'po dnech');
    for ($i = 0; $i <= 4; $i++) {
        $tick = $max * $i / 4;
        $svg .= sprintf('<line class="traffic-chart__grid" x1="%d" x2="%d" y1="%.1F" y2="%.1F"/>', $l, $w - $r, $y($tick), $y($tick));
        $svg .= sprintf('<text class="traffic-chart__axis" x="%d" y="%.1F" text-anchor="end">%s</text>', $l - 8, $y($tick) + 4, $num($tick, $tick == floor($tick) ? 0 : 1));
    }
    $step = max(1, (int) ceil(count($points) / 8));
    foreach ($points as $i => $pt) {
        if (($i % $step === 0 && $last - $i >= $step / 2) || $i === $last) {
            $svg .= sprintf('<text class="traffic-chart__axis" x="%.1F" y="%d" text-anchor="%s">%s</text>', $x($i), $h - 6, $i === $last ? 'end' : ($i === 0 ? 'start' : 'middle'), $date($pt['date'], 'j. n.'));
        }
    }
    $svg .= sprintf('<polygon class="traffic-chart__area" points="%.1F,%.1F %s %.1F,%.1F"/>', $x(0), $y(0), $line('visitors'), $x($last), $y(0));
    $svg .= '<polyline class="traffic-chart__line traffic-chart__line--views" points="' . $line('pageviews') . '"/>';
    $svg .= '<polyline class="traffic-chart__line" points="' . $line('visitors') . '"/>';
    $svg .= sprintf('<line class="traffic-chart__cross" data-cross y1="%d" y2="%d" visibility="hidden"/>', $t, $h - $b);
    foreach ($points as $i => $pt) {
        $svg .= sprintf(
            '<circle class="traffic-chart__dot" cx="%1$.1F" cy="%2$.1F" r="4" data-x="%1$.1F" data-date="%3$s" data-visitors="Návštěvníci: %4$s" data-views="Zobrazené stránky: %5$s"/>',
            $x($i), $y($pt['visitors']), e($pointDate($pt)), $num($pt['visitors']), $num($pt['pageviews'])
        );
    }
    return $svg . '</svg>';
};

$kpis = [
    ['Návštěvníci', $num($c['visitors']), $delta('visitors'), 'každý den počítaní zvlášť'],
    ['Návštěvy', $num($c['visits']), $delta('visits'), 'po půl hodině nečinnosti začíná nová'],
    ['Zobrazené stránky', $num($c['pageviews']), $delta('pageviews'), ''],
    ['Průměrná návštěva', $duration($c['duration']), $delta('duration'), 'jak dlouho měli web před očima'],
    ['Odešli po 1 stránce', $num($c['bounce']) . ' %', $delta('bounce', true), 'čím méně, tím lépe'],
    ['Odkazy a soubory', $num($c['links']), $delta('links'), 'kliknutí na jiné weby a stažené soubory'],
];
$botKind = ['ai' => 'AI', 'search' => 'vyhledávač', 'other' => 'ostatní'];
$bots = array_map(static fn (array $r): array => ['name' => $r['name'] . ' · ' . ($botKind[$r['kind']] ?? $r['kind']), 'hits' => $r['hits']], $report->bots());
$visits = ['name' => 'Zdroj', 'visits' => 'Návštěvy'];
$self = url('/admin/navstevnost');
?>
<header class="admin-head">
  <div>
    <p class="eyebrow">[ NÁVŠTĚVNOST ]</p>
    <h1 class="admin-head__title">Statistiky návštěv</h1>
    <p class="traffic__range"><?= e($date($report->from)) ?> – <?= e($date($report->to)) ?><?php if ($p !== null): ?> · srovnání s <?= e($date($report->prevFrom)) ?> – <?= e($date($report->prevTo)) ?><?php endif; ?></p>
  </div>
  <nav class="chips" aria-label="Období">
    <?php foreach (Report::PERIODS as $key => [, $label]): ?>
    <a class="chip" href="<?= e($self) ?>?obdobi=<?= e($key) ?>"<?= $key === $report->key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<?php if (!$report->hasAnyData()): ?>
<p class="notice">Počítání běží. První čísla se tu ukážou po prvních návštěvách webu.</p>
<?php endif; ?>

<ul class="traffic-kpis">
  <?php foreach ($kpis as [$label, $value, $change, $hint]): ?>
  <li class="traffic-kpi"><span class="traffic-kpi__label"><?= e($label) ?></span><strong class="traffic-kpi__value"><?= e($value) ?></strong><?= $change ?><?php if ($hint !== ''): ?><span class="traffic-kpi__hint"><?= e($hint) ?></span><?php endif; ?></li>
  <?php endforeach; ?>
</ul>

<section class="panel" aria-labelledby="chart-h">
  <div class="traffic-chart__head">
    <h2 class="panel__title" id="chart-h">Návštěvnost <?= $report->weekly ? 'po týdnech' : 'po dnech' ?></h2>
    <p class="traffic-chart__legend"><span class="traffic-chart__key"></span>Návštěvníci <span class="traffic-chart__key traffic-chart__key--views"></span>Zobrazené stránky</p>
  </div>
  <div class="traffic-chart" data-chart>
    <?= $chart($points) ?>
    <p class="traffic-chart__tip" data-tip hidden></p>
  </div>
  <details class="traffic__numbers">
    <summary>Čísla v tabulce</summary>
    <div class="table-wrap">
    <table class="table traffic-table">
      <thead><tr><th scope="col">Datum</th><th scope="col" class="traffic-table__num">Návštěvníci</th><th scope="col" class="traffic-table__num">Zobrazené stránky</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($points) as $pt): ?>
        <tr><th scope="row"><?= e($pointDate($pt)) ?></th><td class="traffic-table__num"><?= $num($pt['visitors']) ?></td><td class="traffic-table__num"><?= $num($pt['pageviews']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </details>
</section>

<h2 class="traffic__subtitle">Odkud lidé přicházejí</h2>
<div class="traffic__grid">
  <?= $table('t-types', 'Druh zdroje', $report->sourceTypes(), $visits, 'visits', $typeLabel) ?>
  <?= $table('t-sources', 'Konkrétní zdroje', $report->sources(), $visits, 'visits') ?>
  <?= $table('t-refs', 'Stránky, které na web odkazují', $report->referrers(), ['name' => 'Stránka', 'visits' => 'Návštěvy'], 'visits', null, '', 'Zatím nikdo nepřišel přes odkaz z jiného webu.') ?>
  <?= $table('t-utm', 'Kampaně (UTM)', $report->campaigns(), ['name' => 'Zdroj / médium / kampaň', 'visits' => 'Návštěvy'], 'visits', null, '', 'Žádné návštěvy z označených odkazů.') ?>
</div>

<h2 class="traffic__subtitle">Co si prohlížejí</h2>
<div class="traffic__grid">
  <?= $table('t-pages', 'Nejnavštěvovanější stránky', $report->pages(), ['name' => 'Stránka', 'views' => 'Zobrazení', 'visitors' => 'Lidí', 'seconds' => 'Průměrně'], 'views') ?>
  <?= $table('t-entry', 'Kde návštěva začala', $report->entryPages(), ['name' => 'Stránka', 'visits' => 'Návštěvy', 'bounce' => 'Hned odešli'], 'visits', null, '„Hned odešli“ = podíl návštěv, které skončily na té jedné stránce.') ?>
  <?= $table('t-links', 'Odkazy ven a soubory', $report->clicks('link', 'file', 'map', 'tel', 'mail'), ['name' => 'Na co klikli', 'clicks' => 'Počet'], 'clicks', $clickLabel, '', 'Zatím žádné kliknutí na odkaz ven ani na soubor.') ?>
</div>

<h2 class="traffic__subtitle">Kdo jsou</h2>
<div class="traffic__grid traffic__grid--thirds">
  <?= $table('t-country', 'Země', $report->dimension('country'), ['name' => 'Země', 'visits' => 'Návštěvy'], 'visits', $countryLabel, 'Podle IP adresy (databáze DB-IP, CC BY 4.0). Adresa se nikam neukládá.') ?>
  <?= $table('t-lang', 'Jazyk prohlížeče', $report->dimension('lang'), ['name' => 'Jazyk', 'visits' => 'Návštěvy'], 'visits', $langLabel) ?>
  <?= $table('t-device', 'Zařízení', $report->dimension('device'), ['name' => 'Zařízení', 'visits' => 'Návštěvy'], 'visits') ?>
  <?= $table('t-browser', 'Prohlížeč', $report->dimension('browser'), ['name' => 'Prohlížeč', 'visits' => 'Návštěvy'], 'visits') ?>
  <?= $table('t-os', 'Systém', $report->dimension('os'), ['name' => 'Systém', 'visits' => 'Návštěvy'], 'visits') ?>
</div>

<h2 class="traffic__subtitle">Co se do návštěv nepočítá</h2>
<div class="traffic__grid">
  <?= $table('t-bots', 'Známí roboti', $bots, ['name' => 'Robot', 'hits' => 'Stránek'], 'hits', null, 'Vyhledávače a AI, které web čtou.', 'Zatím žádný robot.') ?>
  <?= $table('t-refused', 'Odfiltrovaná hlášení', $report->refused(), ['name' => 'Důvod', 'hits' => 'Počet'], 'hits', $refusedLabel, '', 'Nic podezřelého.') ?>
  <?php if ($missing = $report->notFound()): ?>
  <?= $table('t-404', 'Nefunkční adresy (404)', $missing, ['name' => 'Adresa', 'hits' => 'Lidí'], 'hits', null, 'Lidé, kteří přišli na adresu, která neexistuje (třeba starý odkaz).') ?>
  <?php endif; ?>
</div>

<label class="panel traffic__own">
  <input type="checkbox" data-stats-own>
  <span><b>Nepočítat návštěvy z tohoto prohlížeče</b><br><span class="traffic__note">Zapne se samo v každém prohlížeči, ve kterém tuto stránku otevřeš.</span></span>
</label>

<p class="admin-note">Počítá se bez cookies a bez ukládání IP adres: návštěvníka web pozná jen v rámci jednoho dne. Podrobnosti se drží 13 měsíců, denní součty natrvalo. Data o zemích: DB-IP.com (CC BY 4.0).</p>
