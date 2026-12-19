import './styles.scss';
import jazzyPhotoUrl from './assets/jazzy.webp';
import { buildWebsiteWidgetConfig, defaultWebsiteLabels } from './website-boot';
import { mountZiaWidget, openZiaWidgetPanel } from './widget';
import type { ZiaPluginConfig, ZiaWidgetLabels } from './types';

declare global {
  interface Window {
    zippioZia?: {
      mode?: 'plugin' | 'website';
      proxyBaseUrl?: string;
      ajaxUrl?: string;
      ajaxAction?: string;
      nonce?: string;
      licensed?: boolean;
      installUrl?: string;
      supportUrl?: string;
      labels?: Partial<ZiaWidgetLabels>;
      shellMode?: 'setup' | 'after_setup';
      afterSetupIntro?: {
        congratulations?: string;
        waitlist_mention?: string;
      };
    };
  }
}

function wireSiteCheckTriggers(root: HTMLElement): void {
  document.querySelectorAll<HTMLElement>('[data-zippio-zia-open]').forEach((trigger) => {
    trigger.addEventListener('click', (event) => {
      event.preventDefault();
      openZiaWidgetPanel(root);
    });
  });
}

function bootPluginWidget(): void {
  const partial = window.zippioZia;
  if (!partial || partial.mode === 'website') {
    return;
  }

  const labels = { ...defaultWebsiteLabels, ...(partial.labels ?? {}) };
  const config: ZiaPluginConfig = {
    mode: 'plugin',
    photoUrl: jazzyPhotoUrl,
    ajaxUrl: partial.ajaxUrl ?? '',
    ajaxAction: partial.ajaxAction ?? '',
    waitlistAjaxAction: partial.waitlistAjaxAction ?? partial.ajaxAction ?? '',
    nonce: partial.nonce ?? '',
    licensed: partial.licensed === true,
    shellMode: partial.shellMode === 'after_setup' ? 'after_setup' : 'setup',
    afterSetupIntro: {
      congratulations: partial.afterSetupIntro?.congratulations ?? '',
      waitlist_mention: partial.afterSetupIntro?.waitlist_mention ?? '',
    },
    installUrl: partial.installUrl ?? '',
    supportUrl: partial.supportUrl ?? '',
    labels,
  };

  if (config.ajaxUrl === '' || config.ajaxAction === '') {
    return;
  }

  mountZiaWidget(config);
}

async function bootWebsiteWidget(): Promise<void> {
  const partial = window.zippioZia;
  if (!partial || partial.mode !== 'website' || !partial.proxyBaseUrl) {
    return;
  }

  try {
    const config = await buildWebsiteWidgetConfig(
      partial.proxyBaseUrl,
      jazzyPhotoUrl,
      partial.labels ?? {},
    );
    if (typeof partial.installUrl === 'string' && partial.installUrl !== '') {
      config.installUrl = partial.installUrl;
    }
    const root = mountZiaWidget(config);
    wireSiteCheckTriggers(root);
  } catch (bootError) {
    if (bootError instanceof Error) {
      return;
    }
    return;
  }
}

function boot(): void {
  const partial = window.zippioZia;
  if (!partial) {
    return;
  }

  if (partial.mode === 'website') {
    void bootWebsiteWidget();
    return;
  }

  bootPluginWidget();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot);
} else {
  boot();
}