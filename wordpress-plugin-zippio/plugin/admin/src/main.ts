import '@/scss/style.scss';
import './admin-config';
import { initFormEditorToggles, initVariableTags, updateVariableTags } from './form-editor-page';
import { initFormBuilder } from './form-builder';
import { initSettingsPage } from './settings';
import { initTabs } from './tabs';
import { initAppearanceTab } from './appearance';
import { initCopyShortcode } from './copy-shortcode';
import { initSetupWizard, wizardShouldRunInit } from './setup-wizard';
import { qsa, qs } from './dom';

function initSmtpSettings(): void {
  const smtpSettings = qs<HTMLElement>('#smtp-settings');

  qsa<HTMLInputElement>('input[name="zippio_email_settings[use_smtp]"]').forEach((input) => {
    input.addEventListener('change', () => {
      if (smtpSettings) {
        smtpSettings.style.display = input.value === '1' && input.checked ? '' : 'none';
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const wizardRoot = qs<HTMLElement>('#zippio-setup-wizard');
  const formBuilderRoot =
    wizardRoot && qs<HTMLElement>('[data-zippio-wizard-form-builder]', wizardRoot)
      ? wizardRoot
      : document;

  initTabs('.zippio-tabs');

  if (wizardShouldRunInit('initFormEditorToggles', wizardRoot)) {
    initFormEditorToggles();
  }

  if (wizardShouldRunInit('initVariableTags', wizardRoot)) {
    initVariableTags(wizardRoot);
  }

  if (wizardShouldRunInit('initFormBuilder', wizardRoot)) {
    initFormBuilder(
      formBuilderRoot === document
        ? {}
        : {
            root: formBuilderRoot,
          },
      { onFieldsChange: updateVariableTags },
    );
  }

  if (wizardShouldRunInit('initSmtpSettings', wizardRoot)) {
    initSmtpSettings();
  }

  if (wizardShouldRunInit('initSettingsPage', wizardRoot)) {
    initSettingsPage();
  }

  if (wizardShouldRunInit('initCopyShortcode', wizardRoot)) {
    initCopyShortcode();
  }

  if (wizardShouldRunInit('initAppearanceTab', wizardRoot)) {
    initAppearanceTab(wizardRoot ?? document);
  }

  initSetupWizard();
});
