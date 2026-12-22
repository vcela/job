// Clicking a circle label highlights that circle and shows what it asks and how the app helps.
export function initIkigaiDiagram() {
  document.querySelectorAll('[data-ikigai-diagram]').forEach((fig) => {
    const buttons = fig.querySelectorAll('[data-ikigai-pick]');
    const texts = fig.querySelectorAll('[data-ikigai-text]');
    const pick = (key) => {
      fig.dataset.active = key;
      buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.ikigaiPick === key)));
      texts.forEach((t) => { t.hidden = t.dataset.ikigaiText !== key; });
    };
    buttons.forEach((b) => b.addEventListener('click', () => pick(fig.dataset.active === b.dataset.ikigaiPick ? 'none' : b.dataset.ikigaiPick)));
  });
}
