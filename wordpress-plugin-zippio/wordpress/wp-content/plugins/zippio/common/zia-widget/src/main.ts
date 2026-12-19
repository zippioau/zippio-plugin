import './styles.scss';
import jazzyPhotoUrl from './assets/jazzy.webp';
import { mountZiaWidget } from './widget';
import type { ZiaPluginConfig } from './types';

declare global {
  interface Window {
    zippioZia?: Omit<ZiaPluginConfig, 'mode' | 'photoUrl'>;
  }
}

function bootPluginWidget(): void {
  const config = window.zippioZia;
  if (!config) {
    return;
  }

  mountZiaWidget({
    mode: 'plugin',
    photoUrl: jazzyPhotoUrl,
    ...config,
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootPluginWidget);
} else {
  bootPluginWidget();
}