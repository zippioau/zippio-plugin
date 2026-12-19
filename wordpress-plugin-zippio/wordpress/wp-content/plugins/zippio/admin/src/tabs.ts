const TAB_BUTTON_SELECTOR = '.js-tab-button';
const TAB_CONTENT_SELECTOR = '.js-tab-content';
const ACTIVE_CLASS = 'zippio-tabs__button--active';
const HIDDEN_CLASS = 'zippio-hidden';

export function initTabs(containerSelector: string, root: ParentNode = document): void {
  root.querySelectorAll<HTMLElement>(containerSelector).forEach((container) => {
    const nav = container.querySelector<HTMLElement>('.zippio-tabs__nav');
    const buttons = nav
      ? Array.from(nav.querySelectorAll<HTMLElement>(TAB_BUTTON_SELECTOR))
      : Array.from(container.querySelectorAll<HTMLElement>(TAB_BUTTON_SELECTOR));
    const contents = Array.from(
      container.querySelectorAll<HTMLElement>(':scope > ' + TAB_CONTENT_SELECTOR),
    );

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetTab = btn.dataset.tab;
        if (!targetTab) {
          return;
        }

        buttons.forEach((b) => b.classList.remove(ACTIVE_CLASS));
        btn.classList.add(ACTIVE_CLASS);

        contents.forEach((content) => content.classList.add(HIDDEN_CLASS));
        container
          .querySelector<HTMLElement>(`:scope > ${TAB_CONTENT_SELECTOR}[data-tab="${targetTab}"]`)
          ?.classList.remove(HIDDEN_CLASS);
      });
    });
  });
}
