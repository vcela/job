// Replaces the play button with the privacy-friendly player iframe only after a click.
const ALLOWED = /^https:\/\/(www\.youtube-nocookie\.com\/embed\/[\w-]{11}|player\.vimeo\.com\/video\/\d+)(\?[\w=&]*)?$/;

export function initVideoEmbeds() {
  document.querySelectorAll('[data-video-embed]').forEach((box) => {
    const btn = box.querySelector('.video-embed__play');
    const src = box.dataset.src || '';
    if (!btn || !ALLOWED.test(src)) return;
    btn.addEventListener('click', () => {
      const frame = document.createElement('iframe');
      frame.className = 'video-embed__frame';
      frame.src = src + (src.includes('?') ? '&' : '?') + 'autoplay=1';
      frame.title = box.dataset.title || '';
      frame.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
      frame.allowFullscreen = true;
      frame.referrerPolicy = 'strict-origin-when-cross-origin';
      box.classList.add('is-playing');
      btn.replaceWith(frame);
      frame.focus();
    });
  });
}

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
ready(initVideoEmbeds);
