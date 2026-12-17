<?php
use App\Radar\Radar;

$sources = [
    ['World Economic Forum: Future of Jobs Report 2025', 'https://www.weforum.org/publications/the-future-of-jobs-report-2025/'],
    ['ILO: Generative AI and Jobs, refined global index of occupational exposure (2025)', 'https://www.ilo.org/publications/generative-ai-and-jobs-refined-global-index-occupational-exposure'],
    ['Cedefop: Skills forecast', 'https://www.cedefop.europa.eu/en/tools/skills-forecast'],
    ['Anthropic Economic Index', 'https://www.anthropic.com/economic-index'],
    ['ESCO: European Skills, Competences, Qualifications and Occupations', 'https://esco.ec.europa.eu/'],
];
?>
<section class="section section--tight radar-method" id="metodika" aria-labelledby="method-h">
  <h2 class="radar-method__title" id="method-h"><?= e(t('radar.method_title')) ?></h2>
  <p><?= e(t('radar.method_p1')) ?></p>
  <p><?= e(t('radar.method_p2')) ?></p>
  <h3 class="radar-method__sub"><?= e(t('radar.sources')) ?></h3>
  <ul class="radar-method__sources">
    <?php foreach ($sources as [$name, $href]): ?><li><a href="<?= e($href) ?>" rel="noopener" target="_blank"><?= e($name) ?></a></li><?php endforeach; ?>
  </ul>
  <p class="radar-method__note"><?= e(t('radar.disclaimer')) ?> <?= e(t('radar.count', ['n' => count(Radar::slugs()), 'date' => format_date(Radar::REVIEWED)])) ?></p>
</section>
