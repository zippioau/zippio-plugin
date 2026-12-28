import { beforeEach, describe, expect, it } from 'vitest';
import Inputmask from 'inputmask';
// @ts-expect-error inputmask does not ship types for internal handlers
import { EventHandlers } from 'inputmask/lib/eventhandlers.js';
import {
  initPhoneInputs,
  registerPhoneMaskAliases,
  resetPhoneMaskAliasesForTests,
} from '../phone-mask';

beforeEach(() => {
  resetPhoneMaskAliasesForTests();
  registerPhoneMaskAliases();
});

describe('phone mask typing', () => {
  it('rejects leading national trunk 0 on embedded AU mask', () => {
    const im = new Inputmask({ alias: 'zippio_phone_au', showMaskOnHover: false });
    const emptyNationalBuffer = '+61 _ ____ ____'.split('');
    expect(im.opts.preValidation?.(emptyNationalBuffer, 4, '0')).toBe(false);
    expect(im.opts.preValidation?.('+61 4 ____ ____'.split(''), 6, '0')).toBe(true);
  });

  it('does not insert calling code when typing national trunk 0 on AU mask', () => {
    const input = document.createElement('input');
    input.type = 'tel';
    input.className = 'zippio-input js-zippio-phone';
    input.dataset.phoneCountry = 'au';
    document.body.appendChild(input);

    initPhoneInputs(document.body);
    input.focus();

    const keydown = new KeyboardEvent('keydown', {
      key: '0',
      code: 'Digit0',
      bubbles: true,
      cancelable: true,
    });
    Object.defineProperty(keydown, 'key', { value: '0' });
    EventHandlers.keyEvent.call(input, keydown);

    expect(input.value).not.toMatch(/\+61\s+6\s*1/);

    input.remove();
  });
});