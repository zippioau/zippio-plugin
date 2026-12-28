import Inputmask from 'inputmask';
import {
  DEFAULT_PHONE_COUNTRY,
  PHONE_COUNTRY_MASKS,
  type PhoneCountryCode,
} from './generated/phone-countries-schema';
import {
  callingCodeDigitsFromMask,
  nationalDigitsForCountryMask,
  naiveNationalDigitsFromMaskedBuffer,
  normalizeDigitsForInternationalPhone,
} from './phone-national-format';

const PHONE_ALIAS_PREFIX = 'zippio_phone_';

/** Inputmask uses `onBeforeMask(...) || value`; use when national digits are intentionally empty. */
const EMPTY_NATIONAL_MASK_INPUT = '\u200b';

let aliasesRegistered = false;

function preprocessPhoneValue(value: string, mask: string, country: PhoneCountryCode): string {
  const digits = value.replace(/\D/g, '');
  if (digits === '') {
    return value;
  }

  const normalized = normalizeDigitsForInternationalPhone(digits, mask, country);
  return nationalDigitsForCountryMask(normalized, mask, country);
}

function onBeforeMaskPhoneValue(value: string, preprocess: (value: string) => string): string {
  const processed = preprocess(value);
  if (processed !== '') {
    return processed;
  }

  if (value.replace(/\D/g, '') === '') {
    return value;
  }

  return EMPTY_NATIONAL_MASK_INPUT;
}

function createPhoneMaskOptions(mask: string, country: PhoneCountryCode): Inputmask.Options {
  const preprocess = (value: string) => preprocessPhoneValue(value, mask, country);
  const beforeMask = (value: string) => onBeforeMaskPhoneValue(value, preprocess);

  return {
    mask,
    placeholder: '_',
    onBeforeMask: beforeMask,
    onBeforePaste: beforeMask,
    preValidation(buffer, _pos, char) {
      if (char !== '0' || !callingCodeDigitsFromMask(mask)) {
        return true;
      }

      return naiveNationalDigitsFromMaskedBuffer(buffer, mask, country) !== '';
    },
  };
}

export function registerPhoneMaskAliases(): void {
  if (aliasesRegistered) {
    return;
  }

  const aliases: Record<string, Inputmask.Options> = {};
  (Object.keys(PHONE_COUNTRY_MASKS) as PhoneCountryCode[]).forEach((country) => {
    const aliasKey = `${PHONE_ALIAS_PREFIX}${country}`;
    const mask = PHONE_COUNTRY_MASKS[country];
    aliases[aliasKey] = createPhoneMaskOptions(mask, country);
  });

  Inputmask.extendAliases(aliases);
  aliasesRegistered = true;
}

/** @internal Test-only: Inputmask keeps alias defs on a global prototype. */
export function resetPhoneMaskAliasesForTests(): void {
  aliasesRegistered = false;
}

function resolvePhoneCountry(raw: string | undefined): PhoneCountryCode {
  if (raw && raw in PHONE_COUNTRY_MASKS) {
    return raw as PhoneCountryCode;
  }

  return DEFAULT_PHONE_COUNTRY;
}

export function initPhoneInputs(container: ParentNode): void {
  registerPhoneMaskAliases();

  container.querySelectorAll<HTMLInputElement>('.js-zippio-phone').forEach((input) => {
    const country = resolvePhoneCountry(input.dataset.phoneCountry);
    Inputmask({ alias: `${PHONE_ALIAS_PREFIX}${country}`, showMaskOnHover: false }).mask(input);
  });
}