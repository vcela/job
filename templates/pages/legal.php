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
  <h2>Proč</h2>
  <p>[DOPLNIT: účely a právní základy, doba uchování, příjemci (hosting, e-mail, OpenAI), předávání mimo EU, práva subjektu údajů]</p>
<?php else: ?>
  <h2>O službě</h2>
  <p>[DOPLNIT: popis služby, provozovatel, podmínky registrace, pravidla veřejných profilů, odpovědnost za AI odhady, ukončení účtu]</p>
<?php endif; ?>
</div>
