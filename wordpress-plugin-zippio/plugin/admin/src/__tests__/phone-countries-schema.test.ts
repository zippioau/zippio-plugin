import { describe, expect, it } from 'vitest';
import {
  PHONE_COUNTRY_CODES,
  PHONE_COUNTRY_LABELS,
  type PhoneCountryCode,
} from '../generated/phone-countries-schema';

function countryLabelSortKey(label: string): string {
  return label
    .normalize('NFD')
    .replace(/\p{M}/gu, '')
    .toLocaleLowerCase('en');
}

describe('phone countries schema', () => {
  it('lists countries A–Z by name in the form editor dropdown', () => {
    const labels = PHONE_COUNTRY_CODES.map((code) => PHONE_COUNTRY_LABELS[code as PhoneCountryCode]);

    for (let index = 1; index < labels.length; index++) {
      const previous = countryLabelSortKey(labels[index - 1]);
      const current = countryLabelSortKey(labels[index]);
      expect(
        previous.localeCompare(current, 'en', { numeric: true }),
        `expected "${labels[index - 1]}" before "${labels[index]}"`,
      ).toBeLessThanOrEqual(0);
    }
  });
});