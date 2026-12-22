export function initCvDocToolbar() {
  document.querySelectorAll('[data-cvdoc-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
  });
  const sheet = document.querySelector('[data-cvdoc-filename]');
  if (!sheet) return;
  // The browser offers the page title as the PDF file name.
  const title = document.title;
  window.addEventListener('beforeprint', () => { document.title = sheet.dataset.cvdocFilename; });
  window.addEventListener('afterprint', () => { document.title = title; });
}
