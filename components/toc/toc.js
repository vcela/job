// Marks the table-of-contents link of the section currently being read.
export function initToc() {
  document.querySelectorAll('[data-toc]').forEach((nav) => {
    const links = [...nav.querySelectorAll('a[href^="#"]')];
    const pairs = links
      .map((a) => [a, document.getElementById(decodeURIComponent(a.hash.slice(1)))])
      .filter(([, h]) => h);
    if (!pairs.length) return;
    let current = null;
    const set = (link) => {
      if (link === current) return;
      if (current) current.removeAttribute('aria-current');
      current = link;
      if (link) link.setAttribute('aria-current', 'location');
    };
    const update = () => {
      const line = window.innerHeight * 0.3;
      let active = null;
      for (const [a, h] of pairs) {
        if (h.getBoundingClientRect().top - line <= 0) active = a;
        else break;
      }
      const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
      set(atEnd ? pairs[pairs.length - 1][0] : active);
    };
    let ticking = false;
    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => { ticking = false; update(); });
    }, { passive: true });
    window.addEventListener('resize', update);
    update();
  });
}
