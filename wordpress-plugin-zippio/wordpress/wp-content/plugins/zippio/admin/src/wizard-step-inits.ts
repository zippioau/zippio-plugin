import { initFormEditorToggles, initVariableTags, updateVariableTags } from './form-editor-page';
import { initFormBuilder } from './form-builder';
import { initSettingsPage } from './settings';
import { initAppearanceTab } from './appearance';
import { initCopyShortcode } from './copy-shortcode';
import { wizardShouldRunInit, type ZippioSetupWizardRuntimeConfig } from './setup-wizard';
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

export function runWizardStepInits(
  wizardRoot: HTMLElement | null,
  config: ZippioSetupWizardRuntimeConfig,
): void {
  const formBuilderRoot =
    wizardRoot && qs<HTMLElement>('[data-zippio-wizard-form-builder]', wizardRoot)
      ? wizardRoot
      : document;

  if (wizardShouldRunInit('initFormEditorToggles', wizardRoot, config)) {
    initFormEditorToggles();
  }

  if (wizardShouldRunInit('initVariableTags', wizardRoot, config)) {
    initVariableTags(wizardRoot ?? document);
  }

  if (wizardShouldRunInit('initFormBuilder', wizardRoot, config)) {
    initFormBuilder(
      formBuilderRoot === document
        ? {}
        : {
            root: formBuilderRoot,
          },
      { onFieldsChange: updateVariableTags },
    );
  }

  if (wizardShouldRunInit('initSmtpSettings', wizardRoot, config)) {
    initSmtpSettings();
  }

  if (wizardShouldRunInit('initSettingsPage', wizardRoot, config)) {
    initSettingsPage();
  }

  if (wizardShouldRunInit('initCopyShortcode', wizardRoot, config)) {
    initCopyShortcode();
  }

  if (wizardShouldRunInit('initAppearanceTab', wizardRoot, config)) {
    initAppearanceTab(wizardRoot ?? document);
  }
}