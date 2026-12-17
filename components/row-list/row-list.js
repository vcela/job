// Repeating form rows: add from the <template>, remove with the × button. Without JS one empty row is rendered.
export function initRowLists() {
  document.querySelectorAll('[data-row-list]').forEach((list) => {
    const rows = list.querySelector('[data-rows]');
    const template = list.querySelector('[data-row-template]');
    const add = list.querySelector('[data-row-add]');
    let counter = rows.children.length + 100;

    list.querySelectorAll('[data-row-remove]').forEach((btn) => { btn.hidden = false; });
    add.hidden = false;

    add.addEventListener('click', () => {
      const html = template.innerHTML.replaceAll('__i__', String(counter++));
      rows.insertAdjacentHTML('beforeend', html);
      rows.lastElementChild.querySelector('input, select')?.focus();
    });
    rows.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-row-remove]');
      if (!btn) return;
      const row = btn.closest('[data-row]');
      const next = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      (next?.querySelector('input, select') || add).focus();
    });
  });
}
