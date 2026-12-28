import { describe, expect, it } from 'vitest';
import { PHONE_COUNTRY_MASKS } from '../generated/phone-countries-schema';
import {
  nationalDigitsForCountryMask,
  normalizeDigitsForInternationalPhone,
} from '../phone-national-format';

describe('normalizeDigitsForInternationalPhone', () => {
  it('strips national trunk 0 for Australia', () => {
    const mask = PHONE_COUNTRY_MASKS.au;
    expect(normalizeDigitsForInternationalPhone('0400000000', mask, 'au')).toBe('61400000000');
    expect(normalizeDigitsForInternationalPhone('61400000000', mask, 'au')).toBe('61400000000');
    expect(normalizeDigitsForInternationalPhone('610400000000', mask, 'au')).toBe('61400000000');
  });

  it('strips national trunk 0 for United Kingdom', () => {
    const mask = PHONE_COUNTRY_MASKS.gb;
    expect(normalizeDigitsForInternationalPhone('02079460958', mask, 'gb')).toBe('442079460958');
    expect(normalizeDigitsForInternationalPhone('442079460958', mask, 'gb')).toBe('442079460958');
  });

  it('strips national trunk 0 for Germany', () => {
    const mask = PHONE_COUNTRY_MASKS.de;
    expect(normalizeDigitsForInternationalPhone('03012345678', mask, 'de')).toBe('493012345678');
  });

  it('strips national trunk 0 for generic-mask countries', () => {
    const mask = PHONE_COUNTRY_MASKS.at;
    expect(normalizeDigitsForInternationalPhone('06601234567', mask, 'at')).toBe('436601234567');
  });

  it('strips embedded calling code for country-specific masks', () => {
    const auMask = PHONE_COUNTRY_MASKS.au;
    const international = normalizeDigitsForInternationalPhone('0400000000', auMask, 'au');
    expect(nationalDigitsForCountryMask(international, auMask, 'au')).toBe('400000000');

    const genericMask = PHONE_COUNTRY_MASKS.at;
    const atInternational = normalizeDigitsForInternationalPhone('06601234567', genericMask, 'at');
    expect(nationalDigitsForCountryMask(atInternational, genericMask, 'at')).toBe(atInternational);
  });

  it('normalizes Russian national trunk 8', () => {
    const mask = PHONE_COUNTRY_MASKS.ru;
    expect(normalizeDigitsForInternationalPhone('89161234567', mask, 'ru')).toBe('9161234567');
    expect(normalizeDigitsForInternationalPhone('79161234567', mask, 'ru')).toBe('9161234567');
  });
});