// Chips on top of a textarea (one item per line). The textarea stays the form value.
export function initTagInputs() {
  document.querySelectorAll('[data-tag-input]').forEach((root) => {
    const source = root.querySelector('[data-tag-source]');
    const list = root.querySelector('[data-tag-list]');
    const input = root.querySelector('[data-tag-new]');
    const max = Number(root.dataset.max) || 15;
    const removeLabel = root.dataset.removeLabel;
    const suggest = root.querySelector('[data-tag-suggest]');
    let items = source.value.split('\n').map((s) => s.trim()).filter(Boolean);

    root.querySelector('[data-tag-fallback]').hidden = true;
    root.querySelector('[data-tag-ui]').hidden = false;
    if (suggest) suggest.hidden = false;

    const has = (text) => items.some((i) => i.toLowerCase() === text.toLowerCase());
    const sync = () => {
      source.value = items.join('\n');
      list.textContent = '';
      items.forEach((item, index) => {
        const li = document.createElement('li');
        li.className = 'tag-input__chip';
        li.append(document.createTextNode(item));
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'tag-input__remove';
        btn.textContent = '×';
        btn.setAttribute('aria-label', removeLabel.replace('{item}', item));
        btn.addEventListener('click', () => {
          items.splice(index, 1);
          sync();
          input.focus();
        });
        li.append(btn);
        list.append(li);
      });
      input.disabled = items.length >= max;
      root.querySelectorAll('[data-tag-suggestion]').forEach((b) => { b.hidden = has(b.dataset.tagSuggestion); });
    };
    const add = (text) => {
      const value = text.trim().replace(/\s+/g, ' ').slice(0, 80);
      if (!value || has(value) || items.length >= max) return;
      items.push(value);
      sync();
    };

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        add(input.value);
        input.value = '';
      } else if (e.key === 'Backspace' && input.value === '' && items.length) {
        items.pop();
        sync();
      }
    });
    root.querySelector('[data-tag-add]').addEventListener('click', () => {
      add(input.value);
      input.value = '';
      input.focus();
    });
    // Text typed but not confirmed still counts when the form is sent.
    source.form?.addEventListener('submit', () => {
      if (input.value.trim()) add(input.value);
    });
    root.querySelectorAll('[data-tag-suggestion]').forEach((b) => {
      b.addEventListener('click', () => add(b.dataset.tagSuggestion));
    });
    sync();
  });
}
