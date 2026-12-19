import { dispatchChange } from './dom';
import { isDropdownItemHidden } from './dropdown-item-visibility';

let clickOutsideBound = false;

function closeSelect(wrapper: Element): void {
  wrapper.classList.remove('zippio-select--opened');
  const trigger = wrapper.querySelector('.zippio-select-selected');
  trigger?.setAttribute('aria-expanded', 'false');
}

function closeAllSelects(except?: Element): void {
  document.querySelectorAll('.zippio-select--opened').forEach(wrapper => {
    if (except && wrapper === except) {
      return;
    }
    closeSelect(wrapper);
  });
}

function bindClickOutside(): void {
  if (clickOutsideBound) return;
  clickOutsideBound = true;

  document.addEventListener('click', function (e) {
    const target = e.target as Element;
    if (target.closest('.zippio-select--opened')) return;
    closeAllSelects();
  });
}

function setActiveDropdownItem(dropdown: Element, item: Element | null): void {
  dropdown.querySelectorAll('.zippio-select-dropdown__item').forEach(el => {
    el.classList.remove('zippio-select-dropdown__item--active');
    el.removeAttribute('aria-selected');
  });

  if (item) {
    item.classList.add('zippio-select-dropdown__item--active');
    item.setAttribute('aria-selected', 'true');
    item.scrollIntoView({ block: 'nearest' });
  }
}

function isKeyboardSelectableItem(item: HTMLElement): boolean {
  return !isDropdownItemHidden(item);
}

function listItems(dropdown: Element): HTMLElement[] {
  return Array.from(dropdown.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item')).filter(
    isKeyboardSelectableItem,
  );
}

export function initCustomSelects(root: ParentNode): void {
  bindClickOutside();

  root.querySelectorAll<HTMLSelectElement>('select.js-zippio-select:not(.zippio-select-hidden)').forEach(select => {
    const existingClasses = select.className;
    select.className = existingClasses.replace('js-zippio-select', 'js-zippio-select zippio-select-hidden');
    select.tabIndex = -1;

    const wrapper = document.createElement('div');
    wrapper.className = 'zippio-select';
    select.parentNode?.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    const controlId = select.id;
    const listId = controlId !== '' ? `${controlId}-list` : '';

    const selected = document.createElement('div');
    selected.className = 'zippio-select-selected zippio-select-selected--placeholder';
    selected.setAttribute('role', 'button');
    selected.setAttribute('tabindex', '0');
    selected.setAttribute('aria-expanded', 'false');
    if (listId !== '') {
      selected.setAttribute('aria-controls', listId);
    }
    if (controlId !== '') {
      selected.id = controlId;
      select.removeAttribute('id');
    }
    if (select.hasAttribute('aria-required')) {
      selected.setAttribute('aria-required', select.getAttribute('aria-required') ?? 'true');
    }
    if (select.hasAttribute('aria-invalid')) {
      selected.setAttribute('aria-invalid', select.getAttribute('aria-invalid') ?? 'true');
      select.removeAttribute('aria-invalid');
    }
    if (select.hasAttribute('aria-describedby')) {
      const describedBy = select.getAttribute('aria-describedby');
      if (describedBy) {
        selected.setAttribute('aria-describedby', describedBy);
      }
      select.removeAttribute('aria-describedby');
    }

    selected.innerText = select.dataset.placeholder || 'Select...';
    wrapper.appendChild(selected);

    const dropdown = document.createElement('div');
    dropdown.className = 'zippio-select-dropdown';
    dropdown.setAttribute('role', 'listbox');
    if (listId !== '') {
      dropdown.id = listId;
    }
    select.querySelectorAll('option').forEach((option, index) => {
      if (option.value === '') return;
      const div = document.createElement('div');
      div.className = 'zippio-select-dropdown__item' + (index == select.selectedIndex ? ' zippio-select-dropdown__item--selected' : '');
      div.setAttribute('role', 'option');
      div.dataset.index = String(index);
      if (option.dataset.note && option.dataset.note.length) div.dataset.note = option.dataset.note;

      const enabledDaysAttr = option.getAttribute('data-enabled-days');
      if (enabledDaysAttr) {
        div.dataset.enabledDays = enabledDaysAttr;
      }

      div.innerText = option.innerText;
      dropdown.appendChild(div);
    });
    wrapper.appendChild(dropdown);

    const selectDropdownItem = (target: HTMLElement): void => {
      selected.innerText = target.innerText;
      selected.classList.remove('zippio-select-selected--placeholder');
      closeSelect(wrapper);
      dropdown.querySelectorAll('.zippio-select-dropdown__item--selected').forEach(item => item.classList.remove('zippio-select-dropdown__item--selected'));
      target.classList.add('zippio-select-dropdown__item--selected');
      const optionIndex = Number(target.dataset.index);
      const option = select.querySelectorAll('option')[optionIndex];
      if (option) option.selected = true;

      const field = select.closest('.zippio-field');
      if (field) {
        field.querySelectorAll<HTMLElement>('.zippio-field__note').forEach(el => el.style.display = 'none');
        if (target.dataset.note && target.dataset.note.length) {
          const el = field.querySelector<HTMLElement>('.zippio-field__note[data-index="' + target.dataset.index + '"]');
          if (el) el.style.display = '';
        }
      }

      dispatchChange(select);
    };

    const openDropdown = (): void => {
      closeAllSelects(wrapper);
      wrapper.classList.add('zippio-select--opened');
      selected.setAttribute('aria-expanded', 'true');
      const items = listItems(dropdown);
      const current = items.find(item => item.classList.contains('zippio-select-dropdown__item--selected')) ?? items[0] ?? null;
      setActiveDropdownItem(dropdown, current);
    };

    selected.addEventListener('click', function () {
      if (wrapper.classList.contains('zippio-select--opened')) {
        closeSelect(wrapper);
      } else {
        openDropdown();
      }
    });

    dropdown.addEventListener('click', function (e) {
      const target = e.target as HTMLElement;
      if (!target.matches('.zippio-select-dropdown__item')) return;
      if (isDropdownItemHidden(target)) return;
      selectDropdownItem(target);
    });

    selected.addEventListener('keydown', function (e) {
      const items = listItems(dropdown);
      const activeItem = items.find(item => item.classList.contains('zippio-select-dropdown__item--active')) ?? null;
      let activeIndex = activeItem ? items.indexOf(activeItem) : -1;

      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!wrapper.classList.contains('zippio-select--opened')) {
          openDropdown();
          activeIndex = e.key === 'ArrowDown' ? 0 : Math.max(items.length - 1, 0);
        } else if (items.length > 0) {
          if (e.key === 'ArrowDown') {
            activeIndex = activeIndex < 0 ? 0 : Math.min(activeIndex + 1, items.length - 1);
          } else {
            activeIndex = activeIndex < 0 ? items.length - 1 : Math.max(activeIndex - 1, 0);
          }
        }
        setActiveDropdownItem(dropdown, items[activeIndex] ?? null);
        return;
      }

      if (e.key === 'Enter') {
        if (wrapper.classList.contains('zippio-select--opened') && activeIndex >= 0 && items[activeIndex]) {
          e.preventDefault();
          selectDropdownItem(items[activeIndex]);
        }
        return;
      }

      if (e.key === 'Escape') {
        if (wrapper.classList.contains('zippio-select--opened')) {
          e.preventDefault();
          closeSelect(wrapper);
          selected.focus();
        }
        return;
      }

      if (e.key === 'Tab' && wrapper.classList.contains('zippio-select--opened')) {
        closeSelect(wrapper);
      }
    });
  });
}