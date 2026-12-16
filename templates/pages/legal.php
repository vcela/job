<section class="page-head">
  <h1 class="page-head__title"><?= e(t('legal.' . $doc)) ?></h1>
  <p class="notice"><?= e(t('legal.draft')) ?></p>
</section>
<div class="prose prose--page">
<?php if ($doc === 'privacy'): ?>
  <h2>Správce</h2>
  <p>[DOPLNIT: jméno, IČO, adresa a kontakt provozovatele]</p>
  <h2>Jaké údaje zpracováváme</h2>
  <ul><li>Účet: e-mail, jméno (nepovinné), heslo uložené jen jako hash.</li><li>Obsah, který do aplikace zadáš: profil, dovednosti, dotazníky, sledované firmy a nabídky.</li><li>Pseudonymní produktová analytika: typ akce a čas, bez e-mailu, jména a IP adresy.</li></ul>
  <h2>Měření návštěvnosti</h2>
  <p>Návštěvnost měříme vlastním nástrojem přímo na našem serveru, bez cookies a bez služeb třetích stran. Ukládáme, kterou stránku sis prohlédl(a), odkud jsi přišel(a) (třeba vyhledávač nebo odkaz), typ zařízení, prohlížeč a systém, jazyk prohlížeče, zemi a jak dlouho byla stránka na obrazovce. IP adresu neukládáme: zemi z ní zjistíme v okamžiku návštěvy a pak ji zahodíme. Návštěvníka poznáme jen v rámci jednoho dne, podle otisku, který se každý den mění, takže tvé návštěvy z různých dnů nejde propojit. Podrobné záznamy mažeme po 13 měsících, dál zůstávají jen denní součty. Údaje nikomu nepředáváme a slouží jen k tomu, abychom věděli, co lidi na webu zajímá.</p>
  <h2>Proč</h2>
  <p>[DOPLNIT: účely a právní základy, doba uchování, příjemci (hosting, e-mail, OpenAI), předávání mimo EU, práva subjektu údajů]</p>
<?php else: ?>
  <h2>O službě</h2>
  <p>[DOPLNIT: popis služby, provozovatel, podmínky registrace, pravidla veřejných profilů, odpovědnost za AI odhady, ukončení účtu]</p>
<?php endif; ?>
</div>
