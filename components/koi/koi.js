// Origami koi: one-shot moves and the progress stream.
const ONE_SHOT = { jump: 1500, notice: 1250 };

export function koiPlay(el, move) {
  if (!el || !ONE_SHOT[move]) return;
  clearTimeout(el.koiTimer);
  el.classList.remove('koi--jump', 'koi--notice');
  void el.getBoundingClientRect(); // restart the animation when it is already running
  el.classList.add(`koi--${move}`);
  el.koiTimer = setTimeout(() => el.classList.remove(`koi--${move}`), ONE_SHOT[move]);
}

export function koiLevel(el, level) {
  [0, 1, 2, 3, 4].forEach((n) => el.classList.toggle(`koi--l${n}`, n === level));
}

export function koiProgress(stream, percent) {
  const p = Math.max(0, Math.min(100, percent));
  const koi = stream.querySelector('[data-koi]');
  stream.style.setProperty('--koi-p', p);
  stream.setAttribute('aria-valuenow', Math.round(p));
  if (!koi) return;
  koi.classList.add('koi--swim');
  clearTimeout(stream.koiTimer);
  stream.koiTimer = setTimeout(() => {
    koi.classList.remove('koi--swim');
    if (p === 100) koiPlay(koi, 'jump');
  }, 1100);
}

// Any [data-koi-click="jump|notice"] wrapper replays the move of the koi inside it.
export function initKoi() {
  document.querySelectorAll('[data-koi-click]').forEach((box) => {
    box.addEventListener('click', () => koiPlay(box.querySelector('[data-koi]'), box.dataset.koiClick));
  });
}

// Streams rendered with data-koi-p swim from the start to their value once visible.
export function initKoiStreams() {
  const streams = document.querySelectorAll('[data-koi-p]');
  if (!streams.length) return;
  const start = (s) => koiProgress(s, Number(s.dataset.koiP) || 0);
  if (!('IntersectionObserver' in window)) { streams.forEach(start); return; }
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); setTimeout(() => start(e.target), 250); } });
  }, { threshold: 0.4 });
  streams.forEach((s) => io.observe(s));
}
