import '@/scss/style.scss';
import './admin-config';
import { initTabs } from './tabs';
import { initSetupWizard } from './setup-wizard';
import { initSetupWizardNavigation } from './setup-wizard-navigation';
import { runWizardStepInits } from './wizard-step-inits';
import { qs } from './dom';
import type { ZippioSetupWizardRuntimeConfig } from './setup-wizard';

declare const zippioSetupWizard: ZippioSetupWizardRuntimeConfig | undefined;

document.addEventListener('DOMContentLoaded', () => {
  const wizardRoot = qs<HTMLElement>('#zippio-setup-wizard');

  initTabs('.zippio-tabs');

  if (wizardRoot) {
    const runtimeConfig =
      (typeof zippioSetupWizard !== 'undefined' ? zippioSetupWizard : undefined) as
        | ZippioSetupWizardRuntimeConfig
        | undefined;

    if (runtimeConfig) {
      runWizardStepInits(wizardRoot, runtimeConfig);
    }

    initSetupWizard();
    initSetupWizardNavigation(wizardRoot);
    return;
  }

  runWizardStepInits(null, {
    currentStep: 0,
    stepCount: 0,
    scriptInits: [
      'initFormEditorToggles',
      'initVariableTags',
      'initFormBuilder',
      'initSmtpSettings',
      'initSettingsPage',
      'initCopyShortcode',
      'initAppearanceTab',
    ],
  });
});