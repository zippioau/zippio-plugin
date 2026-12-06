import { dispatchChange } from './dom';

let clickOutsideBound = false;

function bindClickOutside(): void {
  if (clickOutsideBound) return;
  clickOutsideBound = true;

  document.addEventListener('click', function (e) {
    const target = e.target as Element;
    if (target.closest('.zippio-select--opened')) return;
    document.querySelectorAll('.zippio-select--opened').forEach(wrapper => wrapper.classList.remove('zippio-select--opened'));
  });
}

export function initCustomSelects(root: ParentNode): void {
  bindClickOutside();

  root.querySelectorAll<HTMLSelectElement>('.js-zippio-select').forEach(select => {
    const existingClasses = select.className;
    select.className = existingClasses.replace('js-zippio-select', 'js-zippio-select zippio-select-hidden');

    const wrapper = document.createElement('div');
    wrapper.className = 'zippio-select';
    select.parentNode?.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    const selected = document.createElement('div');
    selected.className = 'zippio-select-selected zippio-select-selected--placeholder';
    selected.innerText = select.dataset.placeholder || 'Select...';
    wrapper.appendChild(selected);

    const dropdown = document.createElement('div');
    dropdown.className = 'zippio-select-dropdown';
    select.querySelectorAll('option').forEach((option, index) => {
      if (option.value === '') return;
      const div = document.createElement('div');
      div.className = 'zippio-select-dropdown__item' + (index == select.selectedIndex ? ' zippio-select-dropdown__item--selected' : '');
      div.dataset.index = String(index);
      if (option.dataset.note && option.dataset.note.length) div.dataset.note = option.dataset.note;

      if (option.dataset.enabledDays) {
        div.dataset.enabledDays = option.dataset.enabledDays;
      }

      div.innerText = option.innerText;
      dropdown.appendChild(div);
    });
    wrapper.appendChild(dropdown);

    selected.addEventListener('click', function () {
      if (wrapper.classList.contains('zippio-select--opened')) {
        wrapper.classList.remove('zippio-select--opened');
      } else {
        document.querySelectorAll('.zippio-select--opened').forEach(openWrapper => openWrapper.classList.remove('zippio-select--opened'));
        wrapper.classList.add('zippio-select--opened');
      }
    });

    dropdown.addEventListener('click', function (e) {
      const target = e.target as HTMLElement;
      if (!target.matches('.zippio-select-dropdown__item')) return;

      selected.innerText = target.innerText;
      selected.classList.remove('zippio-select-selected--placeholder');
      wrapper.classList.remove('zippio-select--opened');
      dropdown.querySelectorAll('.zippio-select-dropdown__item--selected').forEach(item => item.classList.remove('zippio-select-dropdown__item--selected'));
      target.classList.toggle('zippio-select-dropdown__item--selected');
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
    });
  });
}
