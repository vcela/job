// Shows only the fields that matter and tells the user the AI call is running.
function initForm(form) {
  const job = form.querySelector('select[name="job_id"]');
  const manual = form.querySelector('[data-ai-manual]');
  const groups = form.querySelectorAll('[data-ai-kind]');
  const button = form.querySelector('[data-ai-submit]');
  const busy = form.querySelector('[data-ai-busy]');
  const sync = () => {
    const kind = form.querySelector('input[name="kind"]:checked')?.value;
    groups.forEach((group) => { group.hidden = group.dataset.aiKind !== kind; });
    if (job && manual) manual.hidden = job.value !== '';
  };
  const reset = () => { button.disabled = false; busy.hidden = true; };
  form.addEventListener('change', sync);
  form.addEventListener('submit', () => { button.disabled = true; busy.hidden = false; });
  window.addEventListener('pageshow', reset);
  sync();
}

function initCopy(button) {
  const source = document.getElementById(button.dataset.aiCopy);
  if (!source || !navigator.clipboard) return;
  button.hidden = false;
  const label = button.textContent;
  button.addEventListener('click', async () => {
    await navigator.clipboard.writeText(source.innerText.trim());
    button.textContent = button.dataset.aiCopied;
    setTimeout(() => { button.textContent = label; }, 2000);
  });
}

export function initAiDocs() {
  document.querySelectorAll('[data-ai-form]').forEach(initForm);
  document.querySelectorAll('[data-ai-copy]').forEach(initCopy);
}
