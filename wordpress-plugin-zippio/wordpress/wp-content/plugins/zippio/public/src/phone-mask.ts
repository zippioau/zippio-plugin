import Inputmask from 'inputmask';
import {
  DEFAULT_PHONE_COUNTRY,
  PHONE_COUNTRY_MASKS,
  PHONE_COUNTRY_PASTE_NORMALIZE,
  type PhoneCountryCode,
} from './generated/phone-countries-schema';

const PHONE_ALIAS_PREFIX = 'zippio_phone_';

let aliasesRegistered = false;

function normalizeRussiaPaste(value: string): string {
  let digits = value.replace(/[^\d;]/g, '');
  if (digits.length === 11 && (digits.startsWith('8') || digits.startsWith('7'))) {
    digits = digits.substring(1);
  }
  return digits;
}

function pasteNormalizerForCountry(country: PhoneCountryCode): ((value: string) => string) | undefined {
  const rule = PHONE_COUNTRY_PASTE_NORMALIZE[country];
  if (rule === 'ru') {
    return normalizeRussiaPaste;
  }

  return undefined;
}

export function registerPhoneMaskAliases(): void {
  if (aliasesRegistered) {
    return;
  }

  const aliases: Record<string, Inputmask.Options> = {};
  (Object.keys(PHONE_COUNTRY_MASKS) as PhoneCountryCode[]).forEach((country) => {
    const aliasKey = `${PHONE_ALIAS_PREFIX}${country}`;
    const options: Inputmask.Options = {
      mask: PHONE_COUNTRY_MASKS[country],
      placeholder: '_',
    };
    const onBeforePaste = pasteNormalizerForCountry(country);
    if (onBeforePaste) {
      options.onBeforePaste = onBeforePaste;
    }
    aliases[aliasKey] = options;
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