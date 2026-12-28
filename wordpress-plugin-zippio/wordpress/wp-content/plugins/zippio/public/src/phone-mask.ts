import Inputmask from 'inputmask';
import {
  DEFAULT_PHONE_COUNTRY,
  PHONE_COUNTRY_MASKS,
  type PhoneCountryCode,
} from './generated/phone-countries-schema';
import {
  nationalDigitsForCountryMask,
  normalizeDigitsForInternationalPhone,
} from './phone-national-format';

const PHONE_ALIAS_PREFIX = 'zippio_phone_';

let aliasesRegistered = false;

function preprocessPhoneValue(value: string, mask: string, country: PhoneCountryCode): string {
  const digits = value.replace(/\D/g, '');
  if (digits === '') {
    return value;
  }

  const normalized = normalizeDigitsForInternationalPhone(digits, mask, country);
  return nationalDigitsForCountryMask(normalized, mask, country);
}

function createPhoneMaskOptions(mask: string, country: PhoneCountryCode): Inputmask.Options {
  const preprocess = (value: string) => preprocessPhoneValue(value, mask, country);

  return {
    mask,
    placeholder: '_',
    onBeforeMask: preprocess,
    onBeforePaste: preprocess,
    onBeforeWrite(_event, buffer, caretPos) {
      const digits = buffer.join('').replace(/\D/g, '');
      const normalized = normalizeDigitsForInternationalPhone(digits, mask, country);
      if (normalized === digits) {
        return;
      }

      const forMask = nationalDigitsForCountryMask(normalized, mask, country);
      const formatted = this.format(forMask);
      const newBuffer = formatted.split('');
      let caret = caretPos;
      if (typeof caret === 'number' && digits.length > normalized.length) {
        caret = Math.max(0, caret - (digits.length - normalized.length));
      }

      return {
        refreshFromBuffer: true,
        buffer: newBuffer,
        caret: typeof caret === 'number' ? Math.min(caret, newBuffer.length) : newBuffer.length,
      };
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