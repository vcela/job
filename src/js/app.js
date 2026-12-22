import { initCtCredit } from '../../components/ct-credit/ct-credit.js';
import { initSiteHeader } from '../../components/site-header/site-header.js';
import { initTraffic } from '../../components/traffic/traffic.js';
import { initRowLists } from '../../components/row-list/row-list.js';
import { initTagInputs } from '../../components/tag-input/tag-input.js';
import { initPushToggle } from '../../components/push-toggle/push-toggle.js';
import { initCvForm } from '../../components/cv-form/cv-form.js';
import { initShare, initNativeShare } from '../../components/share/share.js';
import { initQuizSteps } from '../../components/quiz-steps/quiz-steps.js';
import '../../components/video-embed/video-embed.js';
import { initAiDocs } from '../../components/ai-form/ai-form.js';
import { initCvDocToolbar } from '../../components/cvdoc-toolbar/cvdoc-toolbar.js';
import { initKoi, initKoiStreams } from '../../components/koi/koi.js';
import { initIkigaiDiagram } from '../../components/ikigai-diagram/ikigai-diagram.js';
import { initSimulator } from '../../components/sim-chart/sim-chart.js';
import { initBlockEditor, initCoverUpload } from '../../components/block-editor/block-editor.js';
import { initReloChecklists } from '../../components/relo-checklist/relo-checklist.js';
import { initToc } from '../../components/toc/toc.js';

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
  initCtCredit();
  initReveal();
  initShare();
  initNativeShare();
  initQuizSteps();
  initBlockEditor();
  initCoverUpload();
  initConfirm();
  initTraffic();
  initRowLists();
  initTagInputs();
  initCvForm();
  initCvDocToolbar();
  initAiDocs();
  initSimulator();
  initIkigaiDiagram();
  initKoi();
  initKoiStreams();
  initPushToggle();
  initReloChecklists();
  initToc();
  initServiceWorker();
});
