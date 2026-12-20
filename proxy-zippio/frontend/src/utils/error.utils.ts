import { AxiosError } from 'axios';
import type { ApiErrorInfo, ApiResponse } from '@/types';

export class ApiError extends Error {
  public readonly success: false;

  constructor(info: ApiErrorInfo) {
    super(info.message);
    this.name = 'ApiError';
    this.success = false;
  }
}

const isErrorWithMessage = (err: unknown): err is { message: string } =>
  typeof err === 'object' &&
  err !== null &&
  'message' in err &&
  typeof (err as { message: unknown }).message === 'string';

export const isApiErrorInfo = (err: unknown): err is ApiErrorInfo =>
  typeof err === 'object' &&
  err !== null &&
  'success' in err &&
  (err as ApiErrorInfo).success === false &&
  'message' in err &&
  typeof (err as ApiErrorInfo).message === 'string';

export const isFailedApiResponse = <T>(response: ApiResponse<T>): response is ApiResponse<T> & { success: false } =>
  !response.success;

export const toApiError = (err: unknown): ApiError => {
  if (err instanceof ApiError) {
    return err;
  }

  if (err instanceof AxiosError) {
    if (err.response) {
      return new ApiError({ success: false, message: err.response.data?.message || 'Server error' });
    }
    if (err.request) {
      return new ApiError({ success: false, message: 'No response from server' });
    }
    return new ApiError({ success: false, message: 'Request setup error' });
  }

  if (isApiErrorInfo(err)) {
    return new ApiError(err);
  }

  if (isErrorWithMessage(err)) {
    return new ApiError({ success: false, message: err.message || 'Unknown error occurred' });
  }

  if (err instanceof Error) {
    return new ApiError({ success: false, message: err.message });
  }

  return new ApiError({ success: false, message: 'Unknown error occurred' });
};

export const getApiErrorMessage = (err: unknown, fallback = 'Unknown error occurred'): string => {
  const message = toApiError(err).message;
  return message || fallback;
};

/** Throws a normalized {@link ApiError}. Prefer over `return handleApiError(...)` in catch blocks. */
export const handleApiError = (err: unknown): never => {
  throw toApiError(err);
};
