<footer class="site-footer">
  <div class="site-footer__inner">
    <div class="site-footer__brand">
      <?= icon('koi', 'site-footer__mark') ?>
      <p class="site-footer__note"><?= e(t('footer.part_of')) ?></p>
    </div>
    <ul class="site-footer__links">
      <li><a href="<?= e(url('/blog')) ?>"><?= e(t('nav.blog')) ?></a></li>
      <li><a href="<?= e(url('/relokace')) ?>"><?= e(t('appnav.relocate')) ?></a></li>
      <li><a href="<?= e(url('/podminky')) ?>"><?= e(t('legal.terms')) ?></a></li>
      <li><a href="<?= e(url('/soukromi')) ?>"><?= e(t('legal.privacy')) ?></a></li>
      <li><a href="https://czech-this.com/contact"><?= e(t('footer.contact')) ?></a></li>
    </ul>
    <div class="site-footer__bottom">
      <p class="site-footer__copy">© <?= date('Y') ?> Job Ikigai</p>
      <p class="site-footer__credit"><?= component('ct-credit') ?></p>
    </div>
  </div>
</footer>
