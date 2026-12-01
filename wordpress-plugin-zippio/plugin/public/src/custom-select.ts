import { dispatchChange } from './dom';

let clickOutsideBound = false;

function bindClickOutside(): void {
  if (clickOutsideBound) return;
  clickOutsideBound = true;

  document.addEventListener('click', function (e) {
    const target = e.target as Element;
    if (target.closest('.cc-select--opened')) return;
    document.querySelectorAll('.cc-select--opened').forEach(wrapper => wrapper.classList.remove('cc-select--opened'));
  });
}

export function initCustomSelects(root: ParentNode): void {
  bindClickOutside();

  root.querySelectorAll<HTMLSelectElement>('.js-cc-select').forEach(select => {
    const existingClasses = select.className;
    select.className = existingClasses.replace('js-cc-select', 'js-cc-select cc-select-hidden');

    const wrapper = document.createElement('div');
    wrapper.className = 'cc-select';
    select.parentNode?.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    const selected = document.createElement('div');
    selected.className = 'cc-select-selected cc-select-selected--placeholder';
    selected.innerText = select.dataset.placeholder || 'Select...';
    wrapper.appendChild(selected);

    const dropdown = document.createElement('div');
    dropdown.className = 'cc-select-dropdown';
    select.querySelectorAll('option').forEach((option, index) => {
      if (option.value === '') return;
      const div = document.createElement('div');
      div.className = 'cc-select-dropdown__item' + (index == select.selectedIndex ? ' cc-select-dropdown__item--selected' : '');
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
      if (wrapper.classList.contains('cc-select--opened')) {
        wrapper.classList.remove('cc-select--opened');
      } else {
        document.querySelectorAll('.cc-select--opened').forEach(openWrapper => openWrapper.classList.remove('cc-select--opened'));
        wrapper.classList.add('cc-select--opened');
      }
    });

    dropdown.addEventListener('click', function (e) {
      const target = e.target as HTMLElement;
      if (!target.matches('.cc-select-dropdown__item')) return;

      selected.innerText = target.innerText;
      selected.classList.remove('cc-select-selected--placeholder');
      wrapper.classList.remove('cc-select--opened');
      dropdown.querySelectorAll('.cc-select-dropdown__item--selected').forEach(item => item.classList.remove('cc-select-dropdown__item--selected'));
      target.classList.toggle('cc-select-dropdown__item--selected');
      const optionIndex = Number(target.dataset.index);
      const option = select.querySelectorAll('option')[optionIndex];
      if (option) option.selected = true;

      const field = select.closest('.cc-field');
      if (field) {
        field.querySelectorAll<HTMLElement>('.cc-field__note').forEach(el => el.style.display = 'none');
        if (target.dataset.note && target.dataset.note.length) {
          const el = field.querySelector<HTMLElement>('.cc-field__note[data-index="' + target.dataset.index + '"]');
          if (el) el.style.display = '';
        }
      }

      dispatchChange(select);
    });
  });
}
