import { initSiteHeader } from '../../components/site-header/site-header.js';
import { initTraffic } from '../../components/traffic/traffic.js';
import { initRowLists } from '../../components/row-list/row-list.js';
import { initTagInputs } from '../../components/tag-input/tag-input.js';
import { initPushToggle } from '../../components/push-toggle/push-toggle.js';
import { initCvForm } from '../../components/cv-form/cv-form.js';
import { initShare } from '../../components/share/share.js';
import { initBlockEditor, initCoverUpload } from '../../components/block-editor/block-editor.js';

document.documentElement.classList.replace('no-js', 'js');

function initReveal() {
  const items = document.querySelectorAll('.reveal');
  if (!items.length) return;
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    items.forEach((el) => el.classList.add('is-in'));
    return;
  }
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-in');
        io.unobserve(entry.target);
      }
    });
  }, { rootMargin: '0px 0px -10% 0px' });
  items.forEach((el) => io.observe(el));
}

function initConfirm() {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });
}

function initServiceWorker() {
  if (!('serviceWorker' in navigator) || location.protocol !== 'https:') return;
  const base = document.querySelector('link[rel="manifest"]')?.getAttribute('href')?.replace(/manifest\.webmanifest$/, '');
  if (base) navigator.serviceWorker.register(`${base}sw.js`, { scope: base }).catch(() => {});
}

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
ready(() => {
  initSiteHeader();
  initReveal();
  initShare();
  initBlockEditor();
  initCoverUpload();
  initConfirm();
  initTraffic();
  initRowLists();
  initTagInputs();
  initCvForm();
  initPushToggle();
  initServiceWorker();
});
