import { afterEach, describe, expect, it, vi } from 'vitest';

import { initCustomSelects } from '../custom-select';
import { setDropdownItemHidden } from '../dropdown-item-visibility';
import { setFieldError } from '../validation';

function buildSelectField(): HTMLDivElement {
  const field = document.createElement('div');
  field.className = 'zippio-field zippio-field--required';
  field.dataset.variable = 'service';
  const form = document.createElement('form');
  form.className = 'zippio-form';
  form.dataset.id = '9';
  field.innerHTML = `
    <select id="zippio-form-9-service" class="js-zippio-select" name="service" aria-required="true" data-placeholder="Choose">
      <option selected disabled></option>
      <option value="a">Option A</option>
      <option value="b">Option B</option>
    </select>
  `;
  form.appendChild(field);
  document.body.appendChild(form);
  return field;
}

afterEach(() => {
  document.body.innerHTML = '';
});

describe('initCustomSelects', () => {
  it('moves the control id to the trigger and removes the native select from tab order', () => {
    const field = buildSelectField();
    initCustomSelects(field);

    const select = field.querySelector('select') as HTMLSelectElement;
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;

    expect(select.id).toBe('');
    expect(select.tabIndex).toBe(-1);
    expect(trigger.id).toBe('zippio-form-9-service');
    expect(trigger.getAttribute('role')).toBe('button');
    expect(trigger.getAttribute('tabindex')).toBe('0');
    expect(trigger.getAttribute('aria-required')).toBe('true');
    expect(trigger.getAttribute('aria-controls')).toBe('zippio-form-9-service-list');
  });

  it('opens with arrow keys, selects with Enter, and closes with Escape', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    const select = field.querySelector('select') as HTMLSelectElement;

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    expect(field.querySelector('.zippio-select')?.classList.contains('zippio-select--opened')).toBe(true);
    expect(trigger.getAttribute('aria-expanded')).toBe('true');

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    expect(field.querySelector('.zippio-select')?.classList.contains('zippio-select--opened')).toBe(false);
    expect(select.value).toBe('a');

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(field.querySelector('.zippio-select')?.classList.contains('zippio-select--opened')).toBe(false);
    expect(trigger.getAttribute('aria-expanded')).toBe('false');
    expect(document.activeElement).toBe(trigger);
  });

  it('migrates validation aria attributes from the native select to the trigger', () => {
    const field = buildSelectField();
    const select = field.querySelector('select') as HTMLSelectElement;
    select.setAttribute('aria-invalid', 'true');
    select.setAttribute('aria-describedby', 'zippio-form-9-service-error');

    initCustomSelects(field);

    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    expect(select.hasAttribute('aria-invalid')).toBe(false);
    expect(trigger.getAttribute('aria-invalid')).toBe('true');
    expect(trigger.getAttribute('aria-describedby')).toBe('zippio-form-9-service-error');
  });

  it('applies field errors on the trigger after initialization', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    setFieldError(field, 'Service is required.');

    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    expect(trigger.getAttribute('aria-invalid')).toBe('true');
    expect(trigger.getAttribute('aria-describedby')).toBe('zippio-form-9-service-error');
  });

  it('skips availability-hidden items when moving with arrow keys', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    const select = field.querySelector('select') as HTMLSelectElement;
    const items = field.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item');
    setDropdownItemHidden(items[0], true);

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));

    expect(select.value).toBe('b');
  });

  it('closes an open list when Tab is pressed without trapping focus', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    const wrapper = field.querySelector('.zippio-select') as HTMLElement;

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    expect(wrapper.classList.contains('zippio-select--opened')).toBe(true);

    const tabEvent = new KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true });
    trigger.dispatchEvent(tabEvent);

    expect(wrapper.classList.contains('zippio-select--opened')).toBe(false);
    expect(tabEvent.defaultPrevented).toBe(false);
  });

  it('moves the active class with arrow keys and scrolls the armed option into view', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    const items = field.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item');
    const scrollSpy = vi.spyOn(items[1], 'scrollIntoView');

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    expect(items[0].classList.contains('zippio-select-dropdown__item--active')).toBe(true);

    trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    expect(items[0].classList.contains('zippio-select-dropdown__item--active')).toBe(false);
    expect(items[1].classList.contains('zippio-select-dropdown__item--active')).toBe(true);
    expect(scrollSpy).toHaveBeenCalledWith({ block: 'nearest' });

    scrollSpy.mockRestore();
  });

  it('does not wrap selects that were already enhanced', () => {
    const field = buildSelectField();
    initCustomSelects(field);
    initCustomSelects(field);

    expect(field.querySelectorAll('.zippio-select')).toHaveLength(1);
  });
});