import { describe, expect, it } from 'vitest';
import { getAjaxErrorMessage, getAjaxFieldErrors, parseAjaxResponse } from '../ajax';

describe('parseAjaxResponse', () => {
  it('parses valid JSON payloads', () => {
    expect(parseAjaxResponse('{"success":true,"data":{"message":"ok"}}')).toEqual({
      success: true,
      data: { message: 'ok' },
    });
  });

  it('throws on invalid JSON', () => {
    expect(() => parseAjaxResponse('not-json')).toThrow('Invalid JSON response');
  });
});

describe('getAjaxErrorMessage', () => {
  it('reads message from object payloads', () => {
    expect(getAjaxErrorMessage({ message: 'Form not found' })).toBe('Form not found');
  });

  it('reads legacy string payloads', () => {
    expect(getAjaxErrorMessage('Unauthorized')).toBe('Unauthorized');
  });

  it('returns fallback when message is missing', () => {
    expect(getAjaxErrorMessage({}, 'Fallback')).toBe('Fallback');
  });
});

describe('getAjaxFieldErrors', () => {
  it('returns field_errors when present', () => {
    expect(getAjaxFieldErrors({
      message: 'Invalid form data.',
      field_errors: { email: 'Email is required.' },
    })).toEqual({ email: 'Email is required.' });
  });

  it('returns an empty object when field_errors are absent', () => {
    expect(getAjaxFieldErrors({ message: 'Error' })).toEqual({});
  });
});
