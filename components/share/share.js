// Copy-link button for article sharing.
export function initShare() {
  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        const label = btn.textContent;
        btn.textContent = btn.dataset.copied;
        const status = btn.closest('.share')?.querySelector('[data-copy-status]');
        if (status) status.textContent = btn.dataset.copied;
        setTimeout(() => (btn.textContent = label), 2000);
      } catch {
        window.prompt('', btn.dataset.copy);
      }
    });
  });
}

// Native share sheet on phones; the button stays hidden where the Web Share API is missing.
export function initNativeShare() {
  if (!navigator.share) return;
  document.querySelectorAll('[data-native-share]').forEach((btn) => {
    btn.hidden = false;
    btn.addEventListener('click', () => navigator.share({ title: btn.dataset.title, text: btn.dataset.title, url: btn.dataset.url }).catch(() => {}));
  });
}
