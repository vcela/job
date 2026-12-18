// Shows a busy state while the CV is being read; the request can take tens of seconds.
export function initCvForm() {
  document.querySelectorAll('[data-cv-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const button = form.querySelector('[data-busy-label]');
      if (!button) return;
      button.textContent = button.dataset.busyLabel;
      button.setAttribute('aria-disabled', 'true');
      form.setAttribute('aria-busy', 'true');
      window.setTimeout(() => { button.disabled = true; }, 0);
    });
  });
}
