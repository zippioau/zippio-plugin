import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initSetupWizard, scrollWizardProgressCurrentStepIntoView, wizardShouldRunInit } from '../setup-wizard';

const SKIP_CONFIRM_MESSAGE =
  'Skip this step? You can finish the configuration later from Settings or the form editor.';

function createWizardDom(includeSkipForm = true): void {
  const skipForm = includeSkipForm
    ? `
        <form
          method="post"
          action="/wp-admin/admin-post.php"
          data-zippio-wizard-action="skip"
        >
          <input type="hidden" name="action" value="zippio_wizard_skip_step" />
          <button type="submit">Skip this step</button>
        </form>
      `
    : '';

  document.body.innerHTML = `
    <div id="zippio-setup-wizard">
      <h1 id="zippio-setup-wizard-step-title">Welcome</h1>
      ${skipForm}
    </div>
  `;
}

describe('wizardShouldRunInit', () => {
  const wizardRoot = document.createElement('div');

  it('runs all inits on non-wizard admin pages', () => {
    expect(wizardShouldRunInit('initSettingsPage', null)).toBe(true);
    expect(wizardShouldRunInit('initFormBuilder', null)).toBe(true);
  });

  it('blocks inits on the wizard when scriptInits is missing', () => {
    expect(wizardShouldRunInit('initSettingsPage', wizardRoot, { currentStep: 3, stepCount: 11 })).toBe(
      false,
    );
  });

  it('blocks inits on the wizard when scriptInits is empty', () => {
    expect(
      wizardShouldRunInit('initSettingsPage', wizardRoot, {
        currentStep: 3,
        stepCount: 11,
        scriptInits: [],
      }),
    ).toBe(false);
  });

  it('allows only listed inits for the current wizard step', () => {
    const config = {
      currentStep: 6,
      stepCount: 11,
      scriptInits: ['initSmtpSettings', 'initSettingsPage'],
    };

    expect(wizardShouldRunInit('initSmtpSettings', wizardRoot, config)).toBe(true);
    expect(wizardShouldRunInit('initSettingsPage', wizardRoot, config)).toBe(true);
    expect(wizardShouldRunInit('initFormBuilder', wizardRoot, config)).toBe(false);
  });
});

describe('initSetupWizard', () => {
  let confirmMock: ReturnType<typeof vi.fn<(message?: string) => boolean>>;

  beforeEach(() => {
    confirmMock = vi.fn();
    window.confirm = confirmMock;
  });

  afterEach(() => {
    vi.restoreAllMocks();
    document.body.innerHTML = '';
  });

  it('marks the wizard ready and focuses the step title', () => {
    createWizardDom(false);

    initSetupWizard();

    const root = document.querySelector('#zippio-setup-wizard');
    const title = document.querySelector<HTMLElement>('#zippio-setup-wizard-step-title');

    expect(root?.classList.contains('zippio-setup-wizard--ready')).toBe(true);
    expect(title?.getAttribute('tabindex')).toBe('-1');
    expect(document.activeElement).toBe(title);
  });

  it('cancels skip submit when the user declines the confirmation', () => {
    createWizardDom();
    confirmMock.mockReturnValue(false);
    initSetupWizard();

    const skipForm = document.querySelector<HTMLFormElement>('[data-zippio-wizard-action="skip"]')!;
    const submitEvent = new Event('submit', { cancelable: true });
    const preventDefault = vi.spyOn(submitEvent, 'preventDefault');

    skipForm.dispatchEvent(submitEvent);

    expect(confirmMock).toHaveBeenCalledWith(SKIP_CONFIRM_MESSAGE);
    expect(preventDefault).toHaveBeenCalled();
  });

  it('allows skip submit when the user confirms', () => {
    createWizardDom();
    confirmMock.mockReturnValue(true);
    initSetupWizard();

    const skipForm = document.querySelector<HTMLFormElement>('[data-zippio-wizard-action="skip"]')!;
    const submitEvent = new Event('submit', { cancelable: true });
    const preventDefault = vi.spyOn(submitEvent, 'preventDefault');

    skipForm.dispatchEvent(submitEvent);

    expect(confirmMock).toHaveBeenCalledWith(SKIP_CONFIRM_MESSAGE);
    expect(preventDefault).not.toHaveBeenCalled();
  });

  it('posts skip to admin-post with the skip action field', () => {
    createWizardDom();
    initSetupWizard();

    const skipForm = document.querySelector<HTMLFormElement>('[data-zippio-wizard-action="skip"]');

    expect(skipForm?.method.toLowerCase()).toBe('post');
    expect(skipForm?.action).toContain('/wp-admin/admin-post.php');
    expect(skipForm?.querySelector<HTMLInputElement>('input[name="action"]')?.value).toBe(
      'zippio_wizard_skip_step',
    );
  });
});

describe('scrollWizardProgressCurrentStepIntoView', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('centers the current step in the progress track', () => {
    document.body.innerHTML = `
      <nav class="zippio-setup-wizard__progress" data-zippio-wizard-progress style="width: 200px; overflow: hidden;">
        <ol class="zippio-setup-wizard__progress-list" style="display: flex; width: 800px;">
          <li class="zippio-setup-wizard__progress-item" style="width: 80px; flex: none;"></li>
          <li class="zippio-setup-wizard__progress-item zippio-setup-wizard__progress-item--current" style="width: 80px; flex: none;"></li>
        </ol>
      </nav>
    `;

    const progress = document.querySelector<HTMLElement>('[data-zippio-wizard-progress]')!;
    Object.defineProperty(progress, 'clientWidth', { configurable: true, value: 200 });
    Object.defineProperty(progress, 'scrollWidth', { configurable: true, value: 800 });

    const scrollTo = vi.fn();
    progress.scrollTo = scrollTo;

    scrollWizardProgressCurrentStepIntoView(progress, 'auto');

    expect(scrollTo).toHaveBeenCalled();
    const call = scrollTo.mock.calls[0]?.[0] as ScrollToOptions;
    expect(call.behavior).toBe('auto');
    expect(typeof call.left).toBe('number');
  });
});
