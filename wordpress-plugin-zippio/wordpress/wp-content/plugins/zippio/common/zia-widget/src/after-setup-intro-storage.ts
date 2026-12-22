import { AFTER_SETUP_INTRO_STORAGE_KEY } from './widget-constants';

function swallowStorageError(error: unknown): void {
  if (error instanceof DOMException && error.name.length > 0) {
    return;
  }
}

export function isAfterSetupIntroStoredLocally(): boolean {
  try {
    return window.localStorage.getItem(AFTER_SETUP_INTRO_STORAGE_KEY) === '1';
  } catch (storageReadError) {
    swallowStorageError(storageReadError);
    return false;
  }
}

export function storeAfterSetupIntroPlayedLocally(): void {
  try {
    window.localStorage.setItem(AFTER_SETUP_INTRO_STORAGE_KEY, '1');
  } catch (storageWriteError) {
    swallowStorageError(storageWriteError);
  }
}