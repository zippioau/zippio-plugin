import type { NotifyData, NotifyState } from '@/types';
import { ref } from 'vue';
import { defineStore } from 'pinia';

const THEME_KEY = 'theme';

export const useRootStore = defineStore('root', () => {
  const notify = ref<NotifyState | null>(null);
  const pageLoader = ref<boolean>(false);
  const topMenuToggled = ref<boolean>(false);

  const setNotify = (data: NotifyData): void => {
    const message = Array.isArray(data.message) ? (data.message[0] ?? '') : data.message;
    notify.value = { type: data.type, message } as NotifyState;
  };

  const clearNotify = (): void => {
    notify.value = null;
  };

  const isPageLoading = (): boolean => {
    return pageLoader.value;
  };

  const showPageLoader = (): void => {
    pageLoader.value = true;
  };

  const hidePageLoader = (): void => {
    pageLoader.value = false;
  };

  const initPage = (): void => {
    topMenuToggled.value = false;
    showPageLoader();
  };

  const toggleTopMenu = (): void => {
    topMenuToggled.value = !topMenuToggled.value;
  };

  const isDark = ref<boolean>(false);

  function applyTheme(dark: boolean) {
    if (dark) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
    isDark.value = dark;
    try {
      localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light');
    } catch {
      // Ignore
    }
  }

  function loadThemeFromStorage() {
    try {
      const saved = localStorage.getItem(THEME_KEY);
      if (saved === 'dark') {
        applyTheme(true);
      } else if (saved === 'light') {
        applyTheme(false);
      } else {
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        applyTheme(prefersDark);
      }
    } catch {
      const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      applyTheme(prefersDark);
    }
  }

  const toggleTheme = (): void => {
    applyTheme(!isDark.value);
  };

  // loadThemeFromStorage();

  return {
    notify,
    pageLoader,
    topMenuToggled,
    isDark,
    setNotify,
    clearNotify,
    isPageLoading,
    showPageLoader,
    hidePageLoader,
    initPage,
    toggleTopMenu,
    applyTheme,
    loadThemeFromStorage,
    toggleTheme,
  };
});
