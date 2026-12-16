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
