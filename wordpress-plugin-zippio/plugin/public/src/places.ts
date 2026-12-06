import { getAjaxErrorMessage, parseAjaxResponse } from './ajax';
import { asFormControl } from './dom';
import { validateAddressFieldSelection } from './validation';

const DEBOUNCE_MS = 300;
const MIN_QUERY_LENGTH = 2;

function generateSessionToken(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }

  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
    const random = (Math.random() * 16) | 0;
    const value = char === 'x' ? random : (random & 0x3) | 0x8;
    return value.toString(16);
  });
}

type AddressParts = Record<string, string | number>;

interface PlacesPrediction {
  description: string;
  place_id: string;
}

interface PlacesAddressComponent {
  long_name: string;
  short_name?: string;
  types: string[];
}

interface PlacesLocation {
  lat: number;
  lng: number;
}

interface PlacesDetailsResult {
  place_id?: string;
  formatted_address?: string;
  address_components?: PlacesAddressComponent[];
  geometry?: {
    location?: PlacesLocation;
  };
}

interface AutocompleteProxyData {
  predictions: PlacesPrediction[];
}

interface PlaceDetailsProxyData {
  result: PlacesDetailsResult;
}

type AutocompleteRequestState =
  | { status: 'idle' }
  | { status: 'loading'; query: string }
  | { status: 'success'; query: string; predictions: PlacesPrediction[] }
  | { status: 'error'; query: string; message: string };

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function parsePredictions(data: unknown): PlacesPrediction[] {
  if (!isRecord(data) || !Array.isArray(data.predictions)) {
    return [];
  }

  return data.predictions
    .filter(isRecord)
    .map((prediction) => ({
      description: typeof prediction.description === 'string' ? prediction.description : '',
      place_id: typeof prediction.place_id === 'string' ? prediction.place_id : '',
    }))
    .filter((prediction) => prediction.description !== '' && prediction.place_id !== '');
}

function parsePlaceDetailsResult(data: unknown): PlacesDetailsResult | null {
  if (!isRecord(data) || !isRecord(data.result)) {
    return null;
  }

  return data.result as PlacesDetailsResult;
}

function buildAddressParts(result: PlacesDetailsResult): AddressParts {
  const addressParts: AddressParts = {};

  if (Array.isArray(result.address_components)) {
    for (const component of result.address_components) {
      if (!component?.long_name || !Array.isArray(component.types)) {
        continue;
      }

      for (const type of component.types) {
        if (typeof type === 'string' && type !== '') {
          addressParts[type] = component.long_name;
        }
      }
    }
  }

  addressParts.formatted_address = result.formatted_address ?? '';
  addressParts.place_id = result.place_id ?? '';

  const location = result.geometry?.location;
  if (location && typeof location.lat === 'number' && typeof location.lng === 'number') {
    addressParts.lat = location.lat;
    addressParts.lng = location.lng;
  }

  return addressParts;
}

async function postPlacesAction<T>(
  config: ZippioSettings,
  action: string,
  fields: Record<string, string>,
): Promise<T> {
  const payload = new FormData();
  payload.append('nonce', config.ajax.nonce);
  payload.append('action', action);

  for (const [key, value] of Object.entries(fields)) {
    payload.append(key, value);
  }

  const response = await fetch(config.ajax.url, {
    method: 'POST',
    body: payload,
  });

  const result = parseAjaxResponse<T>(await response.text());
  if (!result.success) {
    throw new Error(getAjaxErrorMessage(result.data, 'Address lookup failed.'));
  }

  if (result.data === undefined || typeof result.data === 'string' || !isRecord(result.data)) {
    throw new Error('Address lookup returned no data.');
  }

  return result.data as T;
}

async function fetchAutocompletePredictions(
  config: ZippioSettings,
  input: string,
  sessionToken: string,
): Promise<PlacesPrediction[]> {
  const data = await postPlacesAction<AutocompleteProxyData>(
    config,
    config.places.actions.autocomplete,
    { input, session_token: sessionToken },
  );

  return parsePredictions(data);
}

async function fetchPlaceDetails(
  config: ZippioSettings,
  placeId: string,
  sessionToken: string,
): Promise<PlacesDetailsResult | null> {
  const data = await postPlacesAction<PlaceDetailsProxyData>(
    config,
    config.places.actions.place_details,
    { place_id: placeId, session_token: sessionToken },
  );

  return parsePlaceDetailsResult(data);
}

function hideDropdown(dropdown: HTMLElement): void {
  dropdown.style.display = 'none';
  dropdown.replaceChildren();
}

function showPredictions(
  dropdown: HTMLElement,
  predictions: PlacesPrediction[],
  onSelect: (prediction: PlacesPrediction) => void,
): void {
  dropdown.replaceChildren();

  if (predictions.length === 0) {
    hideDropdown(dropdown);
    return;
  }

  for (const prediction of predictions) {
    const item = document.createElement('div');
    item.className = 'zippio-select-dropdown__item';
    item.textContent = prediction.description;
    item.addEventListener('mousedown', (event) => {
      event.preventDefault();
      onSelect(prediction);
    });
    dropdown.appendChild(item);
  }

  dropdown.style.display = '';
}

function setupAddressAutocomplete(input: HTMLInputElement, config: ZippioSettings): void {
  const field = input.closest('.zippio-field');
  input.classList.add('zippio-address-autocomplete', 'js-zippio-address-autocomplete');

  const wrapper = document.createElement('div');
  wrapper.style.position = 'relative';
  wrapper.style.width = '100%';
  input.parentNode?.insertBefore(wrapper, input);
  wrapper.appendChild(input);

  const dropdown = document.createElement('div');
  dropdown.className = 'zippio-select-dropdown zippio-address-autocomplete-dropdown';
  dropdown.style.display = 'none';
  wrapper.appendChild(dropdown);

  let debounceTimer: ReturnType<typeof setTimeout> | undefined;
  let activeQuery = '';
  let requestState: AutocompleteRequestState = { status: 'idle' };
  let selecting = false;
  let sessionToken: string | null = null;

  const hiddenInput = () => asFormControl(field?.querySelector('.js-zippio-address-parts') ?? null);

  const ensureSessionToken = (): string => {
    if (!sessionToken) {
      sessionToken = generateSessionToken();
    }
    return sessionToken;
  };

  const clearSessionToken = (): void => {
    sessionToken = null;
  };

  const hasSelectedPlaceId = (): boolean => {
    const hidden = hiddenInput();
    if (!hidden?.value || hidden.value === '{}') {
      return false;
    }

    try {
      const parts = JSON.parse(hidden.value) as Record<string, unknown>;
      return typeof parts.place_id === 'string' && parts.place_id !== '';
    } catch {
      return false;
    }
  };

  const clearAddressParts = (): void => {
    const hidden = hiddenInput();
    if (hidden) {
      hidden.value = '{}';
    }
  };

  const clearFieldError = (): void => {
    field?.classList.remove('zippio-field--error');
    field?.querySelectorAll('.zippio-field__error').forEach((el) => el.remove());
  };

  const applyAddressParts = (addressParts: AddressParts): void => {
    const hidden = hiddenInput();
    if (hidden) {
      hidden.value = JSON.stringify(addressParts);
    }
  };

  const handleSelection = async (prediction: PlacesPrediction): Promise<void> => {
    selecting = true;
    hideDropdown(dropdown);
    input.value = prediction.description;
    clearFieldError();

    const token = ensureSessionToken();

    try {
      const result = await fetchPlaceDetails(config, prediction.place_id, token);
      if (!result?.geometry?.location) {
        field?.classList.add('zippio-field--error');
        clearAddressParts();
        return;
      }

      applyAddressParts(buildAddressParts(result));
    } catch (err) {
      console.warn('Failed to load place details.', err);
      field?.classList.add('zippio-field--error');
      clearAddressParts();
    } finally {
      clearSessionToken();
      selecting = false;
    }
  };

  const runAutocomplete = async (query: string): Promise<void> => {
    activeQuery = query;
    requestState = { status: 'loading', query };
    const token = ensureSessionToken();

    try {
      const predictions = await fetchAutocompletePredictions(config, query, token);
      if (activeQuery !== query || selecting) {
        return;
      }

      requestState = { status: 'success', query, predictions };
      showPredictions(dropdown, predictions, (prediction) => {
        void handleSelection(prediction);
      });
    } catch (err) {
      if (activeQuery !== query || selecting) {
        return;
      }

      const message = err instanceof Error ? err.message : 'Address lookup failed.';
      requestState = { status: 'error', query, message };
      hideDropdown(dropdown);
      console.warn(message, err);
    }
  };

  input.addEventListener('input', () => {
    clearFieldError();
    clearAddressParts();
    ensureSessionToken();

    const query = input.value.trim();
    if (debounceTimer) {
      clearTimeout(debounceTimer);
    }

    if (query.length < MIN_QUERY_LENGTH) {
      activeQuery = query;
      requestState = { status: 'idle' };
      hideDropdown(dropdown);
      return;
    }

    debounceTimer = setTimeout(() => {
      void runAutocomplete(query);
    }, DEBOUNCE_MS);
  });

  input.addEventListener('blur', () => {
    window.setTimeout(() => {
      hideDropdown(dropdown);
    }, 150);
    window.setTimeout(() => {
      if (selecting || !field) {
        return;
      }
      validateAddressFieldSelection(field);
    }, 200);
    window.setTimeout(() => {
      if (selecting || hasSelectedPlaceId()) {
        return;
      }
      clearSessionToken();
    }, DEBOUNCE_MS);
  });

  input.addEventListener('focus', () => {
    ensureSessionToken();

    if (requestState.status === 'success' && requestState.query === input.value.trim()) {
      showPredictions(dropdown, requestState.predictions, (prediction) => {
        void handleSelection(prediction);
      });
    }
  });

  document.addEventListener('click', (event) => {
    if (!wrapper.contains(event.target as Node)) {
      hideDropdown(dropdown);
    }
  });
}

export function initPlacesAutocomplete(config: ZippioSettings): void {
  if (!config.places.enabled) {
    return;
  }

  document.querySelectorAll<HTMLInputElement>('.js-zippio-address').forEach((input) => {
    setupAddressAutocomplete(input, config);
  });
}
