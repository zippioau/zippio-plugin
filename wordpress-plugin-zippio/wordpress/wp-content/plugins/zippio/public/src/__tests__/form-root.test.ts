import { describe, expect, it } from 'vitest';

import { getZippioFormBookingNow, resolveZippioFormRoot } from '../form-root';

describe('resolveZippioFormRoot', () => {
  it('finds a div-based preview form root', () => {
    document.body.innerHTML = `
      <div class="zippio-container">
        <div class="zippio-form" data-booking-now="2026-12-07T10:15:30">
          <input class="js-zippio-datepicker" type="text" />
        </div>
      </div>
    `;

    const input = document.querySelector<HTMLInputElement>('.js-zippio-datepicker');
    const root = resolveZippioFormRoot(input);
    expect(root?.className).toBe('zippio-form');
    expect(getZippioFormBookingNow(input)?.hour).toBe(10);
  });
});