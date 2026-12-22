export function isJsonRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

export async function readResponseJson(response: Response, fallbackMessage: string): Promise<unknown> {
  try {
    return await response.json();
  } catch {
    throw new Error(fallbackMessage);
  }
}

/** WordPress admin-ajax envelopes and Zia proxy JSON errors use `message` or `data.message`. */
export function messageFromJsonBody(body: unknown): string | null {
  if (!isJsonRecord(body)) {
    return null;
  }

  const data = body.data;
  if (isJsonRecord(data) && typeof data.message === 'string' && data.message !== '') {
    return data.message;
  }

  if (typeof body.message === 'string' && body.message !== '') {
    return body.message;
  }

  return null;
}

export function errorFromJsonResponse(
  response: Response,
  body: unknown,
  fallbackMessage: string,
): Error {
  return new Error(messageFromJsonBody(body) ?? fallbackMessage);
}