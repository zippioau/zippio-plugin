import {
  PHONE_COUNTRY_CALLING_CODES,
  PHONE_COUNTRY_PASTE_NORMALIZE,
  phoneCountriesSchema,
  type PhoneCountryCode,
} from './generated/phone-countries-schema';

const DEFAULT_GENERIC_MASK = phoneCountriesSchema.defaultMask;

/**
 * Literal ITU digits baked into a country-specific mask (not used for generic `+9 …` masks).
 */
export function callingCodeDigitsFromMask(mask: string): string | null {
  if (!mask.startsWith('+') || mask === DEFAULT_GENERIC_MASK || /^\+9\s/.test(mask)) {
    return null;
  }

  let index = 1;
  let callingCode = '';
  while (index < mask.length) {
    const character = mask[index];
    if (character >= '0' && character <= '9') {
      callingCode += character;
      index += 1;
      continue;
    }
    if (callingCode.length > 0) {
      break;
    }
    if (character === ' ' || character === '(') {
      index += 1;
      continue;
    }
    break;
  }

  return callingCode.length > 0 ? callingCode : null;
}

export function resolveCallingCode(country: PhoneCountryCode, mask: string): string | null {
  const fromCountry = PHONE_COUNTRY_CALLING_CODES[country];
  if (fromCountry) {
    return fromCountry;
  }

  return callingCodeDigitsFromMask(mask);
}

function stripRussiaNationalTrunk(digits: string): string {
  if (digits.length === 11 && (digits.startsWith('8') || digits.startsWith('7'))) {
    return digits.substring(1);
  }

  const cc = '7';
  if (digits.startsWith(cc) && digits.length > cc.length && digits[cc.length] === '8') {
    return cc + digits.slice(cc.length + 1);
  }

  if (digits.startsWith('8')) {
    return digits.slice(1);
  }

  return digits;
}

/**
 * Strips national trunk prefix (e.g. leading 0, Russian 8) when digits are meant for an
 * international (+country code) mask.
 */
export function normalizeDigitsForInternationalPhone(
  rawDigits: string,
  mask: string,
  country: PhoneCountryCode,
): string {
  const digits = rawDigits.replace(/\D/g, '');
  if (digits === '') {
    return digits;
  }

  if (PHONE_COUNTRY_PASTE_NORMALIZE[country] === 'ru') {
    return stripRussiaNationalTrunk(digits);
  }

  if (!mask.startsWith('+')) {
    return digits;
  }

  const callingCode = resolveCallingCode(country, mask);
  if (!callingCode) {
    return digits;
  }

  const embeddedCallingCode = callingCodeDigitsFromMask(mask);

  if (embeddedCallingCode) {
    if (digits.startsWith(callingCode)) {
      const national = digits.slice(callingCode.length);
      if (national.startsWith('0')) {
        return callingCode + national.slice(1);
      }
      return digits;
    }

    if (digits.startsWith('0')) {
      return digits.slice(1);
    }

    return digits;
  }

  if (digits.startsWith(callingCode)) {
    const national = digits.slice(callingCode.length);
    if (national.startsWith('0')) {
      return callingCode + national.slice(1);
    }
    return digits;
  }

  if (digits.startsWith('0')) {
    return callingCode + digits.slice(1);
  }

  return digits;
}

/**
 * Digits the user entered in the national portion (mask literals such as +61 are excluded).
 */
export function nationalDigitsFromMaskedBuffer(
  buffer: string[],
  mask: string,
  country: PhoneCountryCode,
): string {
  const allDigits = buffer.join('').replace(/\D/g, '');
  if (allDigits === '') {
    return allDigits;
  }

  const callingCode = resolveCallingCode(country, mask);
  const embeddedCallingCode = callingCodeDigitsFromMask(mask);
  if (!embeddedCallingCode || !callingCode) {
    return allDigits;
  }

  let national = allDigits.startsWith(callingCode)
    ? allDigits.slice(callingCode.length)
    : allDigits;

  if (national.startsWith('0')) {
    national = national.slice(1);
  }

  return national;
}

/** National digits before trunk-zero stripping (embedded masks only). */
export function naiveNationalDigitsFromMaskedBuffer(
  buffer: string[],
  mask: string,
  country: PhoneCountryCode,
): string {
  const allDigits = buffer.join('').replace(/\D/g, '');
  const callingCode = resolveCallingCode(country, mask);
  const embeddedCallingCode = callingCodeDigitsFromMask(mask);
  if (!embeddedCallingCode || !callingCode || allDigits === '') {
    return allDigits;
  }

  return allDigits.startsWith(callingCode) ? allDigits.slice(callingCode.length) : allDigits;
}

/**
 * Country-specific masks embed the calling code as literals; Inputmask expects only national digits.
 */
export function nationalDigitsForCountryMask(
  internationalDigits: string,
  mask: string,
  country: PhoneCountryCode,
): string {
  const embeddedCallingCode = callingCodeDigitsFromMask(mask);
  if (!embeddedCallingCode) {
    return internationalDigits;
  }

  const callingCode = resolveCallingCode(country, mask);
  if (callingCode && internationalDigits.startsWith(callingCode)) {
    return internationalDigits.slice(callingCode.length);
  }

  return internationalDigits;
}