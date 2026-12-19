/** Matches compiled public CSS: `.zippio-select-dropdown__item { display: flex !important; }` */
export const DROPDOWN_ITEM_HIDDEN_CLASS = 'zippio-select-dropdown__item--hidden';

export function setDropdownItemHidden(item: HTMLElement, hidden: boolean): void {
  item.classList.toggle(DROPDOWN_ITEM_HIDDEN_CLASS, hidden);
}

export function isDropdownItemHidden(item: HTMLElement): boolean {
  return item.classList.contains(DROPDOWN_ITEM_HIDDEN_CLASS);
}