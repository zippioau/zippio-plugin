import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initPlacesAutocomplete } from '../places';
import { ADDRESS_SELECTION_ERROR } from '../validation';

function createConfig(): ZippioSettings {
  return {
    site_domain: 'example.test',
    ajax: {
      nonce: 'test-nonce',
      url: 'https://example.test/wp-admin/admin-ajax.php',
    },
    places: {
      enabled: true,
      country: 'au',
      actions: {
        autocomplete: 'zippio_places_autocomplete',
        place_details: 'zippio_places_place_details',
      },
    },
    google_recaptcha: {
      enabled: false,
      public_key: false,
    },
  };
}

function createAddressField(): {
  field: HTMLDivElement;
  input: HTMLInputElement;
  hidden: HTMLInputElement;
} {
  const field = document.createElement('div');
  field.className = 'zippio-field';

  const input = document.createElement('input');
  input.type = 'text';
  input.className = 'js-zippio-address';

  const hidden = document.createElement('input');
  hidden.type = 'hidden';
  hidden.className = 'js-zippio-address-parts';
  hidden.value = '{}';

  field.append(input, hidden);
  document.body.append(field);

  return { field, input, hidden };
}

function formDataToRecord(formData: FormData): Record<string, string> {
  const record: Record<string, string> = {};
  formData.forEach((value, key) => {
    record[key] = value.toString();
  });
  return record;
}

function mockAjaxResponse(data: unknown): Response {
  return {
    ok: true,
    text: async () => JSON.stringify({ success: true, data }),
  } as Response;
}

function dispatchInput(input: HTMLInputElement, value: string): void {
  input.value = value;
  input.dispatchEvent(new Event('input', { bubbles: true }));
}

const TEST_SESSION_TOKEN = '550e8400-e29b-41d4-a716-446655440000';

describe('initPlacesAutocomplete', () => {
  let config: ZippioSettings;
  let fetchMock: ReturnType<typeof vi.fn>;

  beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = '';
    config = createConfig();

    fetchMock = vi.fn();
    global.fetch = fetchMock as typeof fetch;

    vi.stubGlobal('crypto', {
      randomUUID: vi.fn(() => TEST_SESSION_TOKEN),
    });
  });

  afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
  });

  it('does not initialize when address autocomplete is disabled', () => {
    const { input } = createAddressField();
    config.places.enabled = false;

    initPlacesAutocomplete(config);

    expect(input.classList.contains('zippio-address-autocomplete')).toBe(false);
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it('debounces autocomplete requests', async () => {
    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'lo');
    expect(fetchMock).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(299);
    expect(fetchMock).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(1);
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it('resets debounce timer when input changes quickly', async () => {
    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'lo');
    await vi.advanceTimersByTimeAsync(200);

    dispatchInput(input, 'lon');
    await vi.advanceTimersByTimeAsync(299);
    expect(fetchMock).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(1);
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it('does not request autocomplete for queries shorter than two characters', async () => {
    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'l');
    await vi.advanceTimersByTimeAsync(300);

    expect(fetchMock).not.toHaveBeenCalled();
  });

  it('sends action, nonce, input, and session_token in autocomplete FormData', async () => {
    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'london');
    await vi.advanceTimersByTimeAsync(300);

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(init.method).toBe('POST');

    const payload = formDataToRecord(init.body as FormData);
    expect(payload).toEqual({
      nonce: 'test-nonce',
      action: 'zippio_places_autocomplete',
      input: 'london',
      session_token: TEST_SESSION_TOKEN,
    });
  });

  it('reuses the same session_token across autocomplete requests until selection', async () => {
    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'lo');
    await vi.advanceTimersByTimeAsync(300);
    dispatchInput(input, 'lon');
    await vi.advanceTimersByTimeAsync(300);

    expect(fetchMock).toHaveBeenCalledTimes(2);
    for (const call of fetchMock.mock.calls) {
      const payload = formDataToRecord((call[1] as RequestInit).body as FormData);
      expect(payload.session_token).toBe(TEST_SESSION_TOKEN);
    }
    expect(crypto.randomUUID).toHaveBeenCalledTimes(1);
  });

  it('sends the same session_token on autocomplete and place details, then starts a new session', async () => {
    const secondToken = '660e8400-e29b-41d4-a716-446655440001';
    vi.mocked(crypto.randomUUID)
      .mockReturnValueOnce(TEST_SESSION_TOKEN)
      .mockReturnValueOnce(secondToken);

    fetchMock.mockImplementation(async (_url, init) => {
      const payload = formDataToRecord((init as RequestInit).body as FormData);

      if (payload.action === config.places.actions.autocomplete) {
        return mockAjaxResponse({
          predictions: [{ description: '10 George St, Sydney NSW', place_id: 'place-sydney' }],
        });
      }

      if (payload.action === config.places.actions.place_details) {
        expect(payload.session_token).toBe(TEST_SESSION_TOKEN);
        return mockAjaxResponse({
          result: {
            place_id: 'place-sydney',
            formatted_address: '10 George St, Sydney NSW 2000, Australia',
            address_components: [],
            geometry: {
              location: { lat: -33.8688, lng: 151.2093 },
            },
          },
        });
      }

      throw new Error(`Unexpected action: ${payload.action}`);
    });

    const { field, input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'sydney');
    await vi.advanceTimersByTimeAsync(300);

    const dropdownItem = field.querySelector('.zippio-address-autocomplete-dropdown .zippio-select-dropdown__item');
    dropdownItem?.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    await vi.runAllTimersAsync();

    dispatchInput(input, 'mel');
    await vi.advanceTimersByTimeAsync(300);

    expect(fetchMock).toHaveBeenCalledTimes(3);
    const thirdPayload = formDataToRecord((fetchMock.mock.calls[2][1] as RequestInit).body as FormData);
    expect(thirdPayload.session_token).toBe(secondToken);
  });

  it('creates a session_token on focus before the user types', async () => {
    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    input.dispatchEvent(new Event('focus'));
    dispatchInput(input, 'london');
    await vi.advanceTimersByTimeAsync(300);

    expect(crypto.randomUUID).toHaveBeenCalledTimes(1);
    const payload = formDataToRecord((fetchMock.mock.calls[0][1] as RequestInit).body as FormData);
    expect(payload.session_token).toBe(TEST_SESSION_TOKEN);
  });

  it('clears the session_token after blur without selection', async () => {
    const secondToken = '660e8400-e29b-41d4-a716-446655440001';
    vi.mocked(crypto.randomUUID)
      .mockReturnValueOnce(TEST_SESSION_TOKEN)
      .mockReturnValueOnce(secondToken);

    fetchMock.mockResolvedValue(
      mockAjaxResponse({
        predictions: [{ description: 'London, UK', place_id: 'place-london' }],
      }),
    );

    const { input } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'london');
    await vi.advanceTimersByTimeAsync(300);
    input.dispatchEvent(new Event('blur'));
    await vi.advanceTimersByTimeAsync(300);

    dispatchInput(input, 'lon');
    await vi.advanceTimersByTimeAsync(300);

    expect(crypto.randomUUID).toHaveBeenCalledTimes(2);
    const secondPayload = formDataToRecord((fetchMock.mock.calls[1][1] as RequestInit).body as FormData);
    expect(secondPayload.session_token).toBe(secondToken);
  });

  it('writes address parts JSON to the hidden input on selection', async () => {
    fetchMock.mockImplementation(async (_url, init) => {
      const payload = formDataToRecord((init as RequestInit).body as FormData);

      if (payload.action === config.places.actions.autocomplete) {
        return mockAjaxResponse({
          predictions: [{ description: '10 George St, Sydney NSW', place_id: 'place-sydney' }],
        });
      }

      if (payload.action === config.places.actions.place_details) {
        expect(payload).toMatchObject({
          nonce: 'test-nonce',
          place_id: 'place-sydney',
          session_token: TEST_SESSION_TOKEN,
        });

        return mockAjaxResponse({
          result: {
            place_id: 'place-sydney',
            formatted_address: '10 George St, Sydney NSW 2000, Australia',
            address_components: [
              {
                long_name: '10',
                types: ['street_number'],
              },
              {
                long_name: 'George Street',
                types: ['route'],
              },
              {
                long_name: 'Sydney',
                types: ['locality', 'political'],
              },
            ],
            geometry: {
              location: { lat: -33.8688, lng: 151.2093 },
            },
          },
        });
      }

      throw new Error(`Unexpected action: ${payload.action}`);
    });

    const { field, input, hidden } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'sydney');
    await vi.advanceTimersByTimeAsync(300);

    const dropdownItem = field.querySelector('.zippio-address-autocomplete-dropdown .zippio-select-dropdown__item');
    expect(dropdownItem).not.toBeNull();

    dropdownItem?.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    await vi.runAllTimersAsync();

    expect(JSON.parse(hidden.value)).toEqual({
      street_number: '10',
      route: 'George Street',
      locality: 'Sydney',
      political: 'Sydney',
      formatted_address: '10 George St, Sydney NSW 2000, Australia',
      place_id: 'place-sydney',
      lat: -33.8688,
      lng: 151.2093,
    });
    expect(field.classList.contains('zippio-field--error')).toBe(false);
    expect(input.value).toBe('10 George St, Sydney NSW');
  });

  it('marks the field as errored when place details have no coordinates', async () => {
    fetchMock.mockImplementation(async (_url, init) => {
      const payload = formDataToRecord((init as RequestInit).body as FormData);

      if (payload.action === config.places.actions.autocomplete) {
        return mockAjaxResponse({
          predictions: [{ description: 'Unknown Place', place_id: 'place-unknown' }],
        });
      }

      if (payload.action === config.places.actions.place_details) {
        return mockAjaxResponse({
          result: {
            place_id: 'place-unknown',
            formatted_address: 'Unknown Place',
            address_components: [],
            geometry: {},
          },
        });
      }

      throw new Error(`Unexpected action: ${payload.action}`);
    });

    const { field, input, hidden } = createAddressField();
    initPlacesAutocomplete(config);

    dispatchInput(input, 'unknown');
    await vi.advanceTimersByTimeAsync(300);

    const dropdownItem = field.querySelector('.zippio-address-autocomplete-dropdown .zippio-select-dropdown__item');
    dropdownItem?.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    await vi.runAllTimersAsync();

    expect(field.classList.contains('zippio-field--error')).toBe(true);
    expect(hidden.value).toBe('{}');
  });

  it('clears field errors and resets address parts on input', () => {
    const { field, input, hidden } = createAddressField();
    hidden.value = '{"place_id":"ChIJkeep","formatted_address":"1 Main St"}';
    field.classList.add('zippio-field--error');
    const errorEl = document.createElement('div');
    errorEl.className = 'zippio-field__error';
    errorEl.textContent = ADDRESS_SELECTION_ERROR;
    field.appendChild(errorEl);

    initPlacesAutocomplete(config);
    dispatchInput(input, 'User is typing');

    expect(field.classList.contains('zippio-field--error')).toBe(false);
    expect(field.querySelector('.zippio-field__error')).toBeNull();
    expect(hidden.value).toBe('{}');
  });

  it('validates address selection on blur when text remains without place_id', async () => {
    const { field, input, hidden } = createAddressField();
    hidden.value = '{}';

    initPlacesAutocomplete(config);
    dispatchInput(input, 'Typed without selecting');
    input.dispatchEvent(new Event('blur'));
    await vi.advanceTimersByTimeAsync(200);

    expect(field.classList.contains('zippio-field--error')).toBe(true);
    expect(field.querySelector('.zippio-field__error')?.textContent).toBe(ADDRESS_SELECTION_ERROR);
  });

  it('does not show a blur error when the address field is empty', async () => {
    const { field, input, hidden } = createAddressField();
    hidden.value = '{}';

    initPlacesAutocomplete(config);
    dispatchInput(input, '');
    input.dispatchEvent(new Event('blur'));
    await vi.advanceTimersByTimeAsync(200);

    expect(field.classList.contains('zippio-field--error')).toBe(false);
    expect(field.querySelector('.zippio-field__error')).toBeNull();
  });

  it('does not show a blur error when hidden parts include a place_id', async () => {
    const { field, input, hidden } = createAddressField();
    hidden.value = '{"place_id":"ChIJkeep","formatted_address":"1 Main St"}';

    initPlacesAutocomplete(config);
    input.value = '1 Main St';
    hidden.value = '{"place_id":"ChIJkeep","formatted_address":"1 Main St"}';
    input.dispatchEvent(new Event('blur'));
    await vi.advanceTimersByTimeAsync(200);

    expect(field.classList.contains('zippio-field--error')).toBe(false);
    expect(field.querySelector('.zippio-field__error')).toBeNull();
  });
});
