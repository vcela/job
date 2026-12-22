// Re-renders the simulator result as the sliders and inputs change (the form also works without JS).
export function initSimulator() {
  const form = document.querySelector('[data-sim-form]');
  if (!form) return;
  form.querySelector('[data-sim-submit]')?.classList.add('sim-form__submit--js');
  let timer;
  let ctrl;
  const update = () => {
    const params = new URLSearchParams(new FormData(form));
    history.replaceState(null, '', `${form.action}?${params}`);
    params.set('partial', '1');
    ctrl?.abort();
    ctrl = new AbortController();
    const box = document.querySelector('[data-sim-result]');
    box?.classList.add('sim-result--busy');
    fetch(`${form.action}?${params}`, { signal: ctrl.signal, credentials: 'same-origin' })
      .then((r) => (r.ok ? r.text() : Promise.reject()))
      .then((html) => {
        const tpl = document.createElement('template');
        tpl.innerHTML = html.trim();
        const next = tpl.content.firstElementChild;
        if (box && next) box.replaceWith(next);
      })
      .catch(() => box?.classList.remove('sim-result--busy'));
  };
  form.addEventListener('input', (e) => {
    const out = form.querySelector(`[data-sim-out="${e.target.name}"]`);
    if (out) out.textContent = e.target.value;
    clearTimeout(timer);
    timer = setTimeout(update, e.target.type === 'range' ? 120 : 450);
  });
  form.addEventListener('change', (e) => {
    if (e.target.tagName === 'SELECT') { clearTimeout(timer); update(); }
  });
}
