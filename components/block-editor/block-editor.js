// Admin block editor: keeps a JSON textarea in sync with an editable list of blocks.
export function initBlockEditor() {
  const root = document.querySelector('[data-block-editor]');
  if (!root) return;
  const source = root.querySelector('[data-block-source]');
  const list = root.querySelector('[data-block-list]');
  const addBar = root.querySelector('[data-block-add]');
  const types = JSON.parse(root.dataset.types);
  const csrf = root.closest('form').querySelector('input[name="_csrf"]').value;
  let blocks;
  try {
    blocks = JSON.parse(source.value || '[]');
  } catch {
    return;
  }
  source.hidden = true;
  addBar.hidden = false;

  const sync = () => {
    source.value = JSON.stringify(blocks);
  };

  const el = (tag, attrs = {}, children = []) => {
    const n = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => (k === 'text' ? (n.textContent = v) : n.setAttribute(k, v)));
    children.forEach((c) => n.append(c));
    return n;
  };

  const upload = async (file) => {
    const fd = new FormData();
    fd.append('image', file);
    fd.append('_csrf', csrf);
    const res = await fetch(root.dataset.uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
    const json = await res.json();
    if (!res.ok) throw new Error(json.error || 'Upload failed');
    return json.url;
  };

  const render = (focusIndex = null) => {
    list.replaceChildren();
    blocks.forEach((b, i) => {
      const id = `blk-${i}`;
      const select = el('select', { class: 'block-editor__type', 'aria-label': `Typ bloku ${i + 1}` });
      Object.entries(types).forEach(([v, label]) => {
        const o = el('option', { value: v, text: label });
        if (v === b.type) o.selected = true;
        select.append(o);
      });
      select.addEventListener('change', () => {
        b.type = select.value;
        sync();
        render(i);
      });

      const tools = el('div', { class: 'block-editor__tools' }, [
        select,
        button('↑', `Posunout blok ${i + 1} nahoru`, i === 0, () => move(i, -1)),
        button('↓', `Posunout blok ${i + 1} dolů`, i === blocks.length - 1, () => move(i, 1)),
        button('×', `Smazat blok ${i + 1}`, false, () => {
          blocks.splice(i, 1);
          sync();
          render(Math.max(0, i - 1));
        }),
      ]);

      const body = el('div', { class: 'block-editor__body' });
      if (b.type === 'img') {
        const file = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', 'aria-label': 'Nahrát obrázek' });
        const status = el('p', { class: 'field__hint', role: 'status' });
        const preview = b.src ? el('img', { src: b.src, alt: '', class: 'block-editor__preview' }) : el('span');
        file.addEventListener('change', async () => {
          if (!file.files[0]) return;
          status.textContent = 'Nahrávám…';
          try {
            b.src = await upload(file.files[0]);
            sync();
            render(i);
          } catch (err) {
            status.textContent = err.message;
          }
        });
        const alt = textInput('Alternativní text (popis pro nevidomé)', b.alt || '', (v) => (b.alt = v));
        const cap = textInput('Popisek pod obrázkem', b.text || '', (v) => (b.text = v));
        body.append(preview, file, status, alt, cap);
      } else {
        const ta = el('textarea', { id, class: 'field__input block-editor__text', rows: b.type.startsWith('h') ? '1' : '4', 'aria-label': `${types[b.type]} – text` });
        ta.value = b.text || '';
        ta.addEventListener('input', () => {
          b.text = ta.value;
          sync();
        });
        body.append(ta);
      }
      list.append(el('li', { class: `block-editor__block block-editor__block--${b.type}` }, [tools, body]));
    });
    if (focusIndex !== null) {
      list.children[focusIndex]?.querySelector('textarea, select')?.focus();
    }
  };

  function button(label, aria, disabled, onClick) {
    const btn = el('button', { type: 'button', class: 'block-editor__btn', 'aria-label': aria, text: label });
    if (disabled) btn.disabled = true;
    btn.addEventListener('click', onClick);
    return btn;
  }

  function textInput(label, value, onInput) {
    const input = el('input', { type: 'text', class: 'field__input', 'aria-label': label, placeholder: label });
    input.value = value;
    input.addEventListener('input', () => {
      onInput(input.value);
      sync();
    });
    return input;
  }

  function move(i, dir) {
    const [b] = blocks.splice(i, 1);
    blocks.splice(i + dir, 0, b);
    sync();
    render(i + dir);
  }

  addBar.addEventListener('click', (e) => {
    const t = e.target.closest('[data-add]');
    if (!t) return;
    blocks.push({ type: t.dataset.add, text: '' });
    sync();
    render(blocks.length - 1);
  });

  sync();
  render();
}

// Cover image upload in the article sidebar.
export function initCoverUpload() {
  const box = document.querySelector('[data-cover]');
  if (!box) return;
  const input = box.querySelector('input[type="file"]');
  const hidden = box.querySelector('input[name="cover_path"]');
  const img = box.querySelector('img');
  const status = box.querySelector('[role="status"]');
  const csrf = box.closest('form').querySelector('input[name="_csrf"]').value;
  input.addEventListener('change', async () => {
    if (!input.files[0]) return;
    status.textContent = 'Nahrávám…';
    const fd = new FormData();
    fd.append('image', input.files[0]);
    fd.append('_csrf', csrf);
    const res = await fetch(box.dataset.uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
    const json = await res.json();
    if (!res.ok) {
      status.textContent = json.error;
      return;
    }
    hidden.value = json.url;
    img.src = json.url;
    img.hidden = false;
    status.textContent = 'Nahráno.';
  });
}
