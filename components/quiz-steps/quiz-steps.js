import { koiProgress, koiPlay } from '../koi/koi.js';

// Turns a long questionnaire into one question at a time with the koi swimming along; without JS all questions show.
export function initQuizSteps() {
  document.querySelectorAll('[data-quiz-steps]').forEach((form) => {
    const qs = [...form.querySelectorAll('.quiz__q')];
    const stream = form.querySelector('.koi-stream');
    const counter = form.querySelector('[data-quiz-count]');
    const prev = form.querySelector('[data-quiz-prev]');
    const submit = form.querySelector('[type=submit]');
    if (qs.length < 2) return;
    form.classList.add('quiz--steps');
    let i = Math.max(0, qs.findIndex((q) => !q.querySelector('input:checked')));
    if (i < 0 || !qs.some((q) => !q.querySelector('input:checked'))) i = qs.length - 1;
    const answered = () => qs.filter((q) => q.querySelector('input:checked')).length;
    const show = (n, focus) => {
      i = Math.max(0, Math.min(qs.length - 1, n));
      qs.forEach((q, k) => { q.hidden = k !== i; });
      if (counter) counter.textContent = `${i + 1} / ${qs.length}`;
      if (prev) prev.hidden = i === 0;
      const done = answered() === qs.length;
      if (submit) submit.hidden = !done;
      if (stream) koiProgress(stream, Math.round((answered() / qs.length) * 100));
      if (focus) qs[i].querySelector('input:checked, input')?.focus({ preventScroll: true });
    };
    form.addEventListener('change', (e) => {
      if (e.target.type !== 'radio') return;
      const k = qs.findIndex((q) => q.contains(e.target));
      if (k === qs.length - 1 || answered() === qs.length) { show(k, false); submit?.focus(); return; }
      setTimeout(() => show(k + 1, true), 260);
    });
    prev?.addEventListener('click', () => show(i - 1, true));
    form.querySelector('[data-quiz-nav]')?.removeAttribute('hidden');
    show(i, false);
    form.addEventListener('submit', () => { const koi = stream?.querySelector('[data-koi]'); if (koi) koiPlay(koi, 'jump'); });
  });
}
