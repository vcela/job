// Mobile navigation: toggle, Escape to close, scroll lock, focus return.
export function initSiteHeader() {
  const header = document.querySelector('[data-site-header]');
  if (!header) return;
  const toggle = header.querySelector('[data-nav-toggle]');
  const nav = header.querySelector('[data-nav]');
  const label = toggle.querySelector('[data-label-open]');

  const setOpen = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    header.classList.toggle('site-header--open', open);
    document.documentElement.classList.toggle('is-scroll-locked', open);
    label.textContent = open ? label.dataset.labelClose : label.dataset.labelOpen;
  };

  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      toggle.focus();
    }
  });
  nav.addEventListener('click', (e) => {
    if (e.target.closest('a')) setOpen(false);
  });
  window.matchMedia('(min-width: 960px)').addEventListener('change', (mq) => {
    if (mq.matches) setOpen(false);
  });

  const onScroll = () => header.classList.toggle('site-header--scrolled', window.scrollY > 8);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
}
