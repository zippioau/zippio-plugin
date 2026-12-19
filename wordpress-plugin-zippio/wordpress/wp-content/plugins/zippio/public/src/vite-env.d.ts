/// <reference types="vite/client" />

interface ZippioAjax {
  nonce: string;
  url: string;
}

interface ZippioGoogleRecaptcha {
  enabled: boolean | number;
  public_key: string | false;
}

interface ZippioPlacesActions {
  autocomplete: string;
  place_details: string;
}

interface ZippioPlaces {
  enabled: boolean;
  country: string;
  actions: ZippioPlacesActions;
}

interface ZippioSettings {
  site_domain: string;
  ajax: ZippioAjax;
  places: ZippioPlaces;
  google_recaptcha: ZippioGoogleRecaptcha;
}

interface GrecaptchaExecuteOptions {
  action: string;
}

interface Grecaptcha {
  execute(siteKey: string, options: GrecaptchaExecuteOptions): Promise<string>;
}

declare const grecaptcha: Grecaptcha;

interface Window {
  zippio?: ZippioSettings;
}
