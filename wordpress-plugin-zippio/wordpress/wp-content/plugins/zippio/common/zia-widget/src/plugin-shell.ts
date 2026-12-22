import { markAfterSetupIntroPlayed } from './plugin-boot';
import {
  isAfterSetupIntroStoredLocally,
  storeAfterSetupIntroPlayedLocally,
} from './after-setup-intro-storage';
import { ZIA_PANEL_OPEN_EVENT } from './widget-constants';
import type { AppendZiaMessage } from './widget-transcript';
import { isComposerEnabled } from './widget-utils';
import type { ZiaHandoffController } from './handoff-state';
import type { ZiaPluginConfig, ZiaWidgetConfig } from './types';

export type PanelOpenController = {
  setOpen: (open: boolean) => void;
};

export function createPanelOpenController(
  panel: HTMLElement,
  launcher: HTMLButtonElement,
  onOpen: () => void,
): PanelOpenController {
  const setOpen = (open: boolean): void => {
    const wasOpen = !panel.hidden;
    panel.classList.toggle('zippio-zia-panel--hidden', !open);
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && !wasOpen) {
      onOpen();
    }
  };

  return { setOpen };
}

export function wireFirstOpenInstruction(
  root: HTMLElement,
  config: ZiaWidgetConfig,
  transcript: HTMLElement,
  appendMessage: AppendZiaMessage,
): () => void {
  let firstOpenShownThisSession = false;

  const maybeShowFirstOpenInstruction = (): void => {
    if (firstOpenShownThisSession) {
      return;
    }

    if (!isComposerEnabled(config)) {
      return;
    }

    if (config.mode === 'plugin' && config.shellMode !== 'setup') {
      return;
    }

    if (transcript.querySelectorAll('.zippio-zia-message').length > 0) {
      return;
    }

    const line = config.firstOpenLine.trim();
    if (line === '') {
      return;
    }

    appendMessage('assistant', line);
    firstOpenShownThisSession = true;
  };

  root.addEventListener(ZIA_PANEL_OPEN_EVENT, () => {
    maybeShowFirstOpenInstruction();
  });

  return maybeShowFirstOpenInstruction;
}

export function applyLicenseNotice(config: ZiaWidgetConfig, licenseNotice: HTMLElement): void {
  if (config.mode === 'plugin' && !config.licensed) {
    licenseNotice.textContent = config.labels.licenseRequired;
    licenseNotice.hidden = false;
    licenseNotice.classList.remove('zippio-zia-license-notice--hidden');
  } else {
    licenseNotice.hidden = true;
    licenseNotice.classList.add('zippio-zia-license-notice--hidden');
  }
}

export function wirePluginShellChrome(options: {
  config: ZiaWidgetConfig;
  launcher: HTMLButtonElement;
  needHelp: HTMLButtonElement;
  close: HTMLButtonElement;
  panel: HTMLElement;
  waitlistForm: HTMLFormElement;
  panelOpen: PanelOpenController;
  handoff: ZiaHandoffController;
}): { afterSetupMode: boolean; setCollapsedAfterSetupChrome: () => void } {
  const { config, launcher, needHelp, close, panel, waitlistForm, panelOpen, handoff } = options;
  const afterSetupMode = config.mode === 'plugin' && config.shellMode === 'after_setup';

  const setCollapsedAfterSetupChrome = (): void => {
    launcher.hidden = true;
    launcher.classList.add('zippio-zia-launcher--hidden');
    needHelp.hidden = false;
    needHelp.classList.remove('zippio-zia-need-help--hidden');
  };

  const setSetupChrome = (): void => {
    launcher.hidden = false;
    launcher.classList.remove('zippio-zia-launcher--hidden');
    needHelp.hidden = true;
    needHelp.classList.add('zippio-zia-need-help--hidden');
  };

  if (afterSetupMode) {
    setCollapsedAfterSetupChrome();
  } else {
    setSetupChrome();
  }

  launcher.addEventListener('click', () => {
    panelOpen.setOpen(panel.hidden);
  });

  needHelp.addEventListener('click', () => {
    panelOpen.setOpen(true);
  });

  close.addEventListener('click', () => {
    if (handoff.getDismissWaitlistOfferOnPanelClose() && waitlistForm.hidden) {
      handoff.closePluginWaitlistOffer();
    }
    panelOpen.setOpen(false);
    if (afterSetupMode) {
      setCollapsedAfterSetupChrome();
    }
  });

  return { afterSetupMode, setCollapsedAfterSetupChrome };
}

export function runAfterSetupIntroIfNeeded(options: {
  config: ZiaPluginConfig;
  afterSetupMode: boolean;
  panelOpen: PanelOpenController;
  appendMessage: AppendZiaMessage;
  handoff: ZiaHandoffController;
  setCollapsedAfterSetupChrome: () => void;
}): void {
  const { config, afterSetupMode, panelOpen, appendMessage, handoff, setCollapsedAfterSetupChrome } = options;

  if (!afterSetupMode) {
    return;
  }

  const playedOnServer = config.afterSetupIntroPlayed;
  const playedLocally = isAfterSetupIntroStoredLocally();
  if (playedOnServer || playedLocally) {
    if (!playedOnServer && playedLocally && config.licensed) {
      void markAfterSetupIntroPlayed(config);
    }
    return;
  }

  storeAfterSetupIntroPlayedLocally();
  panelOpen.setOpen(true);
  appendMessage('assistant', config.afterSetupIntro.congratulations);
  appendMessage('assistant', config.afterSetupIntro.waitlist_mention);
  handoff.applyHandoff('waitlist');
  if (handoff.isPluginWaitlistOfferOpen()) {
    handoff.setDismissWaitlistOfferOnPanelClose(true);
  }
  panelOpen.setOpen(false);
  setCollapsedAfterSetupChrome();
  void markAfterSetupIntroPlayed(config);
}