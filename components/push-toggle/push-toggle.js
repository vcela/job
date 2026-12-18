// Web push opt-in: asks for permission only after a click, and can be switched off again.
const keyBytes = (b64) => {
  const pad = '='.repeat((4 - (b64.length % 4)) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from(raw, (c) => c.charCodeAt(0));
};

const post = (url, csrf, data = {}) => {
  const body = new URLSearchParams({ _csrf: csrf, ...data });
  return fetch(url, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
};

export function initPushToggle() {
  const root = document.querySelector('[data-push][data-vapid]:not([data-vapid=""])');
  if (!root) return;
  const $ = (sel) => root.querySelector(sel);
  const state = $('[data-push-state]');
  const on = $('[data-push-on]');
  const off = $('[data-push-off]');
  const test = $('[data-push-test]');
  const d = root.dataset;

  const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.isSecureContext) {
    state.hidden = true;
    if (isIos && !standalone) $('[data-push-ios]').hidden = false;
    else $('[data-push-unsupported]').hidden = false;
    return;
  }
  if (isIos) $('[data-push-ios]').hidden = standalone;

  const render = (sub) => {
    const denied = Notification.permission === 'denied';
    state.textContent = denied ? d.tDenied : sub ? d.tOn : d.tOff;
    on.hidden = !!sub || denied;
    off.hidden = !sub;
    test.hidden = !sub;
  };

  const registration = () => navigator.serviceWorker.ready;
  registration().then((reg) => reg.pushManager.getSubscription()).then(render).catch(() => render(null));

  on.addEventListener('click', async () => {
    on.disabled = true;
    try {
      const perm = await Notification.requestPermission();
      if (perm !== 'granted') { render(null); return; }
      const reg = await registration();
      const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(d.vapid) });
      const json = sub.toJSON();
      const res = await post(d.sub, d.csrf, { endpoint: json.endpoint, p256dh: json.keys.p256dh, auth: json.keys.auth });
      if (!res.ok) throw new Error('subscribe');
      render(sub);
    } catch {
      state.textContent = d.tFail;
    } finally {
      on.disabled = false;
    }
  });

  off.addEventListener('click', async () => {
    const reg = await registration();
    const sub = await reg.pushManager.getSubscription();
    if (sub) {
      await post(d.unsub, d.csrf, { endpoint: sub.endpoint }).catch(() => {});
      await sub.unsubscribe().catch(() => {});
    }
    render(null);
  });

  test.addEventListener('click', async () => {
    test.disabled = true;
    const res = await post(d.test, d.csrf).catch(() => null);
    const ok = res && res.ok && (await res.json()).ok;
    state.textContent = ok ? d.tSent : d.tFail;
    setTimeout(() => { test.disabled = false; }, 4000);
  });
}
