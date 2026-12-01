export interface AjaxErrorData {
  message?: string;
  field_errors?: Record<string, string>;
  failures?: Record<string, string>;
  partial?: boolean;
}

export interface AjaxResponse<T = unknown> {
  success: boolean;
  data?: T | AjaxErrorData | string;
}

export function getAjaxErrorMessage(data: unknown, fallback = 'Something went wrong. Try again later.'): string {
  if (typeof data === 'string' && data !== '') {
    return data;
  }

  if (data && typeof data === 'object' && 'message' in data) {
    const message = (data as AjaxErrorData).message;
    if (typeof message === 'string' && message !== '') {
      return message;
    }
  }

  return fallback;
}

export function parseAjaxResponse<T = unknown>(body: string): AjaxResponse<T> {
  try {
    return JSON.parse(body) as AjaxResponse<T>;
  } catch {
    throw new Error('Invalid JSON response');
  }
}

export function getAjaxFieldErrors(data: unknown): Record<string, string> {
  if (!data || typeof data !== 'object' || !('field_errors' in data)) {
    return {};
  }

  const fieldErrors = (data as AjaxErrorData).field_errors;
  if (!fieldErrors || typeof fieldErrors !== 'object') {
    return {};
  }

  return fieldErrors;
}
