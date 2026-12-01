import { ref, type Ref } from 'vue';
import { useRootStore } from '@/stores/root';
import { getApiErrorMessage } from '@/utils/error.utils';
import type { ApiResponse } from '@/types';

export interface RunApiActionOptions<TData, TResult> {
  call: () => Promise<ApiResponse<TData>>;
  loadingRef?: Ref<boolean>;
  fallbackError: string;
  successMessage?: string;
  requireData?: boolean;
  onSuccess: (data: TData | undefined, response: ApiResponse<TData>) => TResult;
  onFailure: () => TResult;
}

export function useApiAction(errorMessageRef?: Ref<string | null>) {
  const rootStore = useRootStore();
  const internalErrorMessage = errorMessageRef ?? ref<string | null>(null);

  const notifyError = (message: string): void => {
    internalErrorMessage.value = message;
    rootStore.setNotify({ type: 'error', message });
  };

  const notifySuccess = (message: string): void => {
    rootStore.setNotify({ type: 'success', message });
  };

  async function runApiAction<TData, TResult>(options: RunApiActionOptions<TData, TResult>): Promise<TResult> {
    const { call, loadingRef, fallbackError, successMessage, requireData = false, onSuccess, onFailure } = options;

    if (loadingRef) {
      loadingRef.value = true;
    }
    internalErrorMessage.value = null;

    try {
      const response = await call();
      const hasData = !requireData || (response.data !== undefined && response.data !== null);

      if (response?.success && hasData) {
        if (successMessage) {
          notifySuccess(successMessage);
        }
        return onSuccess(response.data, response);
      }

      notifyError(response?.message || fallbackError);
      return onFailure();
    } catch (error) {
      notifyError(getApiErrorMessage(error, fallbackError));
      return onFailure();
    } finally {
      if (loadingRef) {
        loadingRef.value = false;
      }
    }
  }

  return {
    errorMessage: internalErrorMessage,
    notifyError,
    notifySuccess,
    runApiAction,
  };
}
