// Turns the plain "first 90 days" list into checkboxes; ticks stay in localStorage only.
export function initReloChecklists() {
  document.querySelectorAll('[data-relo-checklist]').forEach((root) => {
    const key = `relo:${root.dataset.reloChecklist}`;
    const bar = root.querySelector('progress');
    const status = root.querySelector('[role="status"]');
    const items = [...root.querySelectorAll('li')];
    let done = new Set();
    try { done = new Set(JSON.parse(localStorage.getItem(key)) || []); } catch { /* storage blocked or broken */ }

    const update = () => {
      const count = items.filter((li) => li.querySelector('input').checked).length;
      bar.value = count;
      status.textContent = count === items.length
        ? root.dataset.done
        : root.dataset.progress.replace('{done}', count).replace('{total}', items.length);
    };

    items.forEach((li, i) => {
      const label = document.createElement('label');
      const box = document.createElement('input');
      box.type = 'checkbox';
      box.checked = done.has(i);
      label.append(box, li.firstElementChild);
      li.append(label);
      box.addEventListener('change', () => {
        if (box.checked) done.add(i); else done.delete(i);
        try { localStorage.setItem(key, JSON.stringify([...done])); } catch { /* keep the tick for this visit */ }
        update();
      });
    });

    root.classList.add('relo-checklist--live');
    bar.hidden = false;
    status.hidden = false;
    update();
  });
}
