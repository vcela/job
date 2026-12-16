// Admin visit statistics: own-browser exclusion and the chart tooltip (mouse, touch, arrow keys).
export function initTraffic() {
  const own = document.querySelector('[data-stats-own]');
  if (own) {
    try {
      if (localStorage.getItem('stats-own') === null) localStorage.setItem('stats-own', '1');
      own.checked = localStorage.getItem('stats-own') === '1';
    } catch (e) { own.disabled = true; }
    own.addEventListener('change', () => {
      localStorage.setItem('stats-own', own.checked ? '1' : '0');
    });
  }

  document.querySelectorAll('[data-chart]').forEach((chart) => {
    const svg = chart.querySelector('svg');
    const tip = chart.querySelector('[data-tip]');
    const line = svg.querySelector('[data-cross]');
    const points = Array.from(svg.querySelectorAll('[data-x]'));
    const width = svg.viewBox.baseVal.width;
    let index = points.length - 1;

    const show = (i) => {
      index = Math.max(0, Math.min(points.length - 1, i));
      const d = points[index].dataset;
      line.setAttribute('x1', d.x);
      line.setAttribute('x2', d.x);
      line.setAttribute('visibility', 'visible');
      points.forEach((p, n) => p.classList.toggle('is-active', n === index));
      tip.textContent = '';
      [[d.date, 'b'], [d.visitors, 'span'], [d.views, 'span']].forEach(([text, tag]) => {
        tip.appendChild(document.createElement(tag)).textContent = text;
      });
      tip.hidden = false;
      const shown = svg.getBoundingClientRect().width;
      const half = tip.offsetWidth / 2;
      tip.style.left = `${Math.max(half, Math.min(shown - half, (d.x * shown) / width))}px`;
    };
    const hide = () => {
      tip.hidden = true;
      line.setAttribute('visibility', 'hidden');
      points.forEach((p) => p.classList.remove('is-active'));
    };
    const move = (e) => {
      const box = svg.getBoundingClientRect();
      const x = ((e.clientX - box.left) / box.width) * width;
      let nearest = 0;
      points.forEach((p, i) => {
        if (Math.abs(p.dataset.x - x) < Math.abs(points[nearest].dataset.x - x)) nearest = i;
      });
      show(nearest);
    };

    svg.addEventListener('pointermove', move);
    svg.addEventListener('pointerdown', move);
    svg.addEventListener('pointerleave', hide);
    svg.addEventListener('focus', () => { if (tip.hidden) show(index); });
    svg.addEventListener('blur', hide);
    svg.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      show(index + (e.key === 'ArrowLeft' ? -1 : 1));
    });
    // On a phone the chart scrolls sideways: start at the latest days.
    chart.scrollLeft = chart.scrollWidth;
  });
}
