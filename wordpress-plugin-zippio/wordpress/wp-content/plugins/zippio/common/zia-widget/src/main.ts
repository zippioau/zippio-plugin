import './styles.scss';
import ziaPhotoUrl from './assets/zia.webp';
import { formatSupportLabel } from './support-label';
import {
  formatWebsiteBootDiagnostic,
  mountWebsiteWidgetBootFailure,
} from './website-boot-failure';
import { buildWebsiteWidgetConfig, defaultWebsiteLabels } from './website-boot';
import { mountZiaWidget, openZiaWidgetPanel } from './widget';
import { parseLocalizedBoolean } from './localized-boolean';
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
      photoUrl?: string;
      labels?: Partial<ZiaWidgetLabels>;
      shellMode?: 'setup' | 'after_setup';
      afterSetupIntro?: {
        congratulations?: string;
        waitlist_mention?: string;
      };
      firstOpenLine?: string;
      afterSetupIntroPlayed?: boolean;
      introMarkAjaxAction?: string;
      waitlistOfferClosed?: boolean;
      waitlistCloseAjaxAction?: string;
      /** When true (site admins), failed website boot shows proxy/error details in the widget panel. */
      bootDiagnostics?: boolean;
    };
  }
}

function resolvePhotoUrl(partial: Window['zippioZia']): string {
  const fromPhp = partial?.photoUrl;
  if (typeof fromPhp === 'string' && fromPhp !== '') {
    return fromPhp;
  }

  return ziaPhotoUrl;
}

const SITE_CHECK_TRIGGER_SELECTOR = '[data-zippio-zia-open], .zippio-zia-site-check-trigger';

let websiteWidgetRoot: HTMLElement | null = null;
let pendingSiteCheckOpen = false;
let siteCheckDelegationInstalled = false;

function openSiteCheckPanel(): void {
  if (websiteWidgetRoot) {
    openZiaWidgetPanel(websiteWidgetRoot);
    pendingSiteCheckOpen = false;
    return;
  }

  pendingSiteCheckOpen = true;
}

function registerWebsiteWidgetRoot(root: HTMLElement): void {
  websiteWidgetRoot = root;
  if (pendingSiteCheckOpen) {
    openZiaWidgetPanel(root);
    pendingSiteCheckOpen = false;
  }
}

function installSiteCheckDelegation(): void {
  if (siteCheckDelegationInstalled) {
    return;
  }

  siteCheckDelegationInstalled = true;
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }

    const trigger = event.target.closest(SITE_CHECK_TRIGGER_SELECTOR);
    if (!trigger) {
      return;
    }

    event.preventDefault();
    openSiteCheckPanel();
  });
}

function bootPluginWidget(): void {
  const partial = window.zippioZia;
  if (!partial || partial.mode === 'website') {
    return;
  }

  const labels = {
    ...defaultWebsiteLabels,
    ...(partial.labels ?? {}),
    support: formatSupportLabel(
      partial.labels?.support ?? defaultWebsiteLabels.support,
      partial.supportUrl ?? '',
    ),
  };
  const config: ZiaPluginConfig = {
    mode: 'plugin',
    photoUrl: resolvePhotoUrl(partial),
    ajaxUrl: partial.ajaxUrl ?? '',
    ajaxAction: partial.ajaxAction ?? '',
    waitlistAjaxAction: partial.waitlistAjaxAction ?? partial.ajaxAction ?? '',
    nonce: partial.nonce ?? '',
    licensed: parseLocalizedBoolean(partial.licensed),
    shellMode: partial.shellMode === 'after_setup' ? 'after_setup' : 'setup',
    afterSetupIntro: {
      congratulations: partial.afterSetupIntro?.congratulations ?? '',
      waitlist_mention: partial.afterSetupIntro?.waitlist_mention ?? '',
    },
    afterSetupIntroPlayed: parseLocalizedBoolean(partial.afterSetupIntroPlayed),
    introMarkAjaxAction: partial.introMarkAjaxAction ?? '',
    waitlistOfferClosed: parseLocalizedBoolean(partial.waitlistOfferClosed),
    waitlistCloseAjaxAction: partial.waitlistCloseAjaxAction ?? '',
    firstOpenLine: partial.firstOpenLine ?? '',
    installUrl: partial.installUrl ?? '',
    contactUrl: '',
    websitesSeoUrl: '',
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
      resolvePhotoUrl(partial),
      partial.labels ?? {},
    );
    if (typeof partial.installUrl === 'string' && partial.installUrl !== '') {
      config.installUrl = partial.installUrl;
    }
    if (typeof partial.firstOpenLine === 'string') {
      config.firstOpenLine = partial.firstOpenLine;
    }
    const root = mountZiaWidget(config);
    registerWebsiteWidgetRoot(root);
  } catch (bootError) {
    console.warn('[Zippio Zia] Website widget failed to start.', bootError);

    const labels = { ...defaultWebsiteLabels, ...(partial.labels ?? {}) };
    const diagnostic =
      partial.bootDiagnostics === true
        ? formatWebsiteBootDiagnostic(bootError, partial.proxyBaseUrl ?? '')
        : undefined;

    const root = mountWebsiteWidgetBootFailure({
      launcherLabel: labels.launcher,
      message: labels.errorGeneric,
      photoUrl: resolvePhotoUrl(partial),
      diagnostic,
    });
    registerWebsiteWidgetRoot(root);
  }
}

function boot(): void {
  const partial = window.zippioZia;
  if (!partial) {
    return;
  }

  if (partial.mode === 'website') {
    installSiteCheckDelegation();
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