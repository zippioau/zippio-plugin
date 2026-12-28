import { beforeEach, describe, expect, it } from 'vitest';
import Inputmask from 'inputmask';
import { PHONE_COUNTRY_MASKS } from '../generated/phone-countries-schema';
import { registerPhoneMaskAliases } from '../phone-mask';

function formatWithCountryAlias(country: keyof typeof PHONE_COUNTRY_MASKS, raw: string): string {
  registerPhoneMaskAliases();
  const input = document.createElement('input');
  document.body.appendChild(input);
  const instance = new Inputmask({ alias: `zippio_phone_${country}`, showMaskOnHover: false });
  instance.mask(input);
  (input as HTMLInputElement & { inputmask?: { setValue: (value: string) => void } }).inputmask?.setValue(raw);
  const value = input.value;
  input.remove();
  return value;
}

describe('phone mask', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  it('formats Australian mobile without national trunk 0', () => {
    expect(formatWithCountryAlias('au', '0400000000')).toBe('+61 4 0000 0000');
  });

  it('formats UK landline without national trunk 0', () => {
    expect(formatWithCountryAlias('gb', '02079460958')).toMatch(/^\+44 20/);
  });
});