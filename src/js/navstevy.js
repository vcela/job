/* Visit statistics for the administration. No cookies; the server tells visitors apart only
   within one day. A page view is reported once the page has really been seen: visible for
   2 seconds, or the visitor touched, clicked, scrolled or pressed a key. Prefetched and
   background pages and automated browsers never report. Browsers that opened the
   administration are left out (switch on the Statistiky page).
   Built to assets/js/navstevy.min.js and loaded by the public layouts, on a 404 page with
   data-status="404". The endpoint is <base>/navsteva (App\Controllers\Visit). */
(function () {
  'use strict';

  window.navstevy = function () {};
  var script = document.currentScript;
  if (!script || !navigator.sendBeacon || navigator.webdriver || location.protocol === 'file:') return;
  try {
    if (localStorage.getItem('stats-own') === '1') return;
  } catch (e) { /* storage blocked: the visit still counts */ }

  var ENDPOINT = new URL('../../navsteva', script.src).href;
  var SEEN_MS = 2000;
  var id = Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(16)), function (b) {
    return ('0' + b.toString(16)).slice(-2);
  }).join('');
  var sent = false;
  var visibleSince = null;
  var total = 0;
  var lastSent = 0;
  var timer;

  function send(data) {
    data.id = id;
    navigator.sendBeacon(ENDPOINT, new Blob([JSON.stringify(data)], { type: 'text/plain' }));
  }

  function pageview() {
    if (sent) return;
    sent = true;
    clearTimeout(timer);
    var query = new URLSearchParams(location.search);
    send({
      t: 'pv',
      p: location.pathname,
      s: script.getAttribute('data-status') === '404' ? 404 : 200,
      r: document.referrer,
      l: navigator.language || '',
      us: query.get('utm_source') || '',
      um: query.get('utm_medium') || '',
      uc: query.get('utm_campaign') || ''
    });
  }

  function report(kind, name) {
    pageview();
    send({ t: 'ev', k: kind, n: name || '' });
  }
  window.navstevy = report;

  function change() {
    if (document.visibilityState !== 'visible') { leave(); return; }
    if (visibleSince !== null) return;
    visibleSince = Date.now();
    if (!sent) timer = setTimeout(pageview, Math.max(0, SEEN_MS - total));
  }

  // Time on the page: only while the tab was visible, sent when it is left.
  function leave() {
    clearTimeout(timer);
    if (visibleSince !== null) {
      total += Date.now() - visibleSince;
      visibleSince = null;
    }
    if (sent && total - lastSent >= 1000) {
      lastSent = total;
      send({ t: 'time', ms: total });
    }
  }

  function click(e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || !a.protocol || !e.isTrusted || (e.type === 'auxclick' && e.button !== 1)) return;
    var file = /\/([^/]+\.(?:pdf|docx?|xlsx?|zip))$/i.exec(a.pathname);
    if (a.protocol === 'tel:') report('tel', a.href.slice(4));
    else if (a.protocol === 'mailto:') report('mail', a.href.slice(7).split('?')[0]);
    else if (file) report('file', file[1]);
    else if (!/^https?:$/.test(a.protocol) || a.hostname === location.hostname) return;
    else if (/(^|\.)mapy\.(cz|com)$|(^|\.)google\.[a-z.]+$|^maps\.app\.goo\.gl$/.test(a.hostname) && /map/.test(a.href)) report('map', '');
    else report('link', a.hostname.replace(/^www\./, '') + a.pathname.replace(/\/$/, ''));
  }


  function start() {
    document.addEventListener('visibilitychange', change);
    window.addEventListener('pagehide', leave);
    window.addEventListener('pageshow', change); // back/forward cache: the same view goes on
    change();
    ['pointerdown', 'keydown', 'touchstart', 'wheel'].forEach(function (type) {
      document.addEventListener(type, function (e) {
        if (e.isTrusted && document.visibilityState === 'visible') pageview();
      }, { capture: true, passive: true });
    });
    document.addEventListener('click', click, true);
    document.addEventListener('auxclick', click, true);
  }

  if (document.prerendering) document.addEventListener('prerenderingchange', start, { once: true });
  else start();
})();
