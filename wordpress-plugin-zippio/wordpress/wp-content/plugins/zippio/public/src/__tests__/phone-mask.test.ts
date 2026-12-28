import { beforeEach, describe, expect, it } from 'vitest';
import Inputmask from 'inputmask';
import { PHONE_COUNTRY_MASKS } from '../generated/phone-countries-schema';
import { registerPhoneMaskAliases, resetPhoneMaskAliasesForTests } from '../phone-mask';

beforeEach(() => {
  resetPhoneMaskAliasesForTests();
  registerPhoneMaskAliases();
});

function formatWithCountryAlias(country: keyof typeof PHONE_COUNTRY_MASKS, raw: string): string {
  registerPhoneMaskAliases();
  const instance = new Inputmask({ alias: `zippio_phone_${country}`, showMaskOnHover: false });
  return instance.format(raw);
}

describe('phone mask', () => {
  it('formats Australian mobile without national trunk 0', () => {
    expect(formatWithCountryAlias('au', '0400000000')).toBe('+61 4 0000 0000');
    expect(formatWithCountryAlias('au', '0')).toBe('+61 _ ____ ____');
  });

  it('formats UK landline without national trunk 0', () => {
    expect(formatWithCountryAlias('gb', '02079460958')).toMatch(/^\+44 20/);
  });
});