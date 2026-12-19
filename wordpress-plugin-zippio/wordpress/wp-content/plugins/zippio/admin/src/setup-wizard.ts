import { qs } from './dom';

export interface ZippioSetupWizardConfig {
  currentStep: number;
  stepCount: number;
}

export interface ZippioSetupWizardRuntimeConfig extends ZippioSetupWizardConfig {
  scriptInits?: string[];
}

declare global {
  const zippioSetupWizard: ZippioSetupWizardRuntimeConfig | undefined;
}

export function wizardShouldRunInit(
  initName: string,
  wizardRoot: HTMLElement | null,
  config?: ZippioSetupWizardRuntimeConfig,
): boolean {
  if (!wizardRoot) {
    return true;
  }

  const runtimeConfig =
    config ??
    (typeof zippioSetupWizard !== 'undefined' ? zippioSetupWizard : undefined);
  const inits = runtimeConfig?.scriptInits;
  if (!inits || inits.length === 0) {
    return false;
  }

  return inits.includes(initName);
}

const SKIP_CONFIRM_MESSAGE =
  'Skip this step? You can finish the configuration later from Settings or the form editor.';

const PROGRESS_SCROLL_EDGE_TOLERANCE = 2;

function focusStepTitle(root: HTMLElement): void {
  const title = qs<HTMLElement>('#zippio-setup-wizard-step-title', root);
  if (!title) {
    return;
  }

  if (!title.hasAttribute('tabindex')) {
    title.setAttribute('tabindex', '-1');
  }

  title.focus({ preventScroll: true });
}

function bindSkipConfirmation(root: HTMLElement): void {
  const skipForm = qs<HTMLFormElement>('[data-zippio-wizard-action="skip"]', root);
  if (!skipForm) {
    return;
  }

  skipForm.addEventListener('submit', (event) => {
    if (window.confirm(SKIP_CONFIRM_MESSAGE)) {
      return;
    }

    event.preventDefault();
  });
}

function getProgressScrollTarget(progress: HTMLElement): HTMLElement | null {
  return progress.querySelector<HTMLElement>('.zippio-setup-wizard__progress-item--current');
}

/**
 * Keeps the active step chip centered (or as visible as possible) inside the progress track.
 */
export function scrollWizardProgressCurrentStepIntoView(
  progress: HTMLElement,
  behavior: ScrollBehavior = 'auto',
): void {
  const target = getProgressScrollTarget(progress);
  if (!target) {
    return;
  }

  const maxScrollLeft = progress.scrollWidth - progress.clientWidth;
  if (maxScrollLeft <= 0) {
    return;
  }

  const progressRect = progress.getBoundingClientRect();
  const targetRect = target.getBoundingClientRect();
  const targetCenter =
    progress.scrollLeft + (targetRect.left - progressRect.left) + targetRect.width / 2;
  const nextScrollLeft = Math.min(
    maxScrollLeft,
    Math.max(0, targetCenter - progress.clientWidth / 2),
  );

  progress.scrollTo({ left: nextScrollLeft, behavior });
}

function progressCanScroll(progress: HTMLElement): boolean {
  return progress.scrollWidth - progress.clientWidth > PROGRESS_SCROLL_EDGE_TOLERANCE;
}

function updateProgressNavState(
  progress: HTMLElement,
  prevButton: HTMLButtonElement | null,
  nextButton: HTMLButtonElement | null,
): void {
  const canScroll = progressCanScroll(progress);

  if (prevButton) {
    prevButton.hidden = !canScroll;
    prevButton.disabled = !canScroll || progress.scrollLeft <= PROGRESS_SCROLL_EDGE_TOLERANCE;
  }

  if (nextButton) {
    nextButton.hidden = !canScroll;
    nextButton.disabled =
      !canScroll ||
      progress.scrollLeft >=
        progress.scrollWidth - progress.clientWidth - PROGRESS_SCROLL_EDGE_TOLERANCE;
  }
}

function scrollProgressByPage(
  progress: HTMLElement,
  direction: 'prev' | 'next',
  prevButton: HTMLButtonElement | null,
  nextButton: HTMLButtonElement | null,
): void {
  const delta = direction === 'prev' ? -progress.clientWidth * 0.85 : progress.clientWidth * 0.85;
  progress.scrollBy({ left: delta, behavior: 'smooth' });
  window.requestAnimationFrame(() => {
    updateProgressNavState(progress, prevButton, nextButton);
  });
}

function isProgressStepLink(target: EventTarget | null): target is HTMLAnchorElement {
  return target instanceof Element && target.closest('a.zippio-setup-wizard__progress-link') !== null;
}

function bindProgressDragScroll(progress: HTMLElement, onDragEnded: (moved: boolean) => void): void {
  let isDragging = false;
  let startX = 0;
  let startScrollLeft = 0;
  let moved = false;

  const endDrag = (): void => {
    if (!isDragging) {
      return;
    }

    isDragging = false;
    progress.classList.remove('zippio-setup-wizard__progress--dragging');

    if (moved) {
      onDragEnded(true);
    }
  };

  progress.addEventListener('pointerdown', (event) => {
    if (event.button !== 0 || isProgressStepLink(event.target)) {
      return;
    }

    isDragging = true;
    moved = false;
    startX = event.clientX;
    startScrollLeft = progress.scrollLeft;
    progress.classList.add('zippio-setup-wizard__progress--dragging');
    progress.setPointerCapture(event.pointerId);
  });

  progress.addEventListener('pointermove', (event) => {
    if (!isDragging) {
      return;
    }

    const delta = event.clientX - startX;
    if (Math.abs(delta) > 6) {
      moved = true;
    }

    if (!moved) {
      return;
    }

    progress.scrollLeft = startScrollLeft - delta;
    event.preventDefault();
  });

  progress.addEventListener('pointerup', endDrag);
  progress.addEventListener('pointercancel', endDrag);
}

function bindProgressSlider(root: HTMLElement): void {
  const progress = qs<HTMLElement>('[data-zippio-wizard-progress]', root);
  if (!progress) {
    return;
  }

  const prevButton = qs<HTMLButtonElement>('[data-zippio-wizard-progress-nav="prev"]', root);
  const nextButton = qs<HTMLButtonElement>('[data-zippio-wizard-progress-nav="next"]', root);

  let blockProgressLinkClick = false;

  const syncNav = (): void => {
    updateProgressNavState(progress, prevButton, nextButton);
  };

  const centerCurrentStep = (behavior: ScrollBehavior = 'auto'): void => {
    scrollWizardProgressCurrentStepIntoView(progress, behavior);
    syncNav();
  };

  prevButton?.addEventListener('click', () => {
    scrollProgressByPage(progress, 'prev', prevButton, nextButton);
  });

  nextButton?.addEventListener('click', () => {
    scrollProgressByPage(progress, 'next', prevButton, nextButton);
  });

  progress.addEventListener('scroll', syncNav, { passive: true });

  bindProgressDragScroll(progress, (moved) => {
    if (moved) {
      blockProgressLinkClick = true;
    }
  });

  progress.addEventListener(
    'click',
    (event) => {
      if (!blockProgressLinkClick || !isProgressStepLink(event.target)) {
        return;
      }

      event.preventDefault();
      event.stopPropagation();
      blockProgressLinkClick = false;
    },
    true,
  );

  centerCurrentStep('auto');
  window.requestAnimationFrame(() => {
    centerCurrentStep('smooth');
  });

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver(() => {
      centerCurrentStep('auto');
    });
    observer.observe(progress);
    observer.observe(progress.querySelector('.zippio-setup-wizard__progress-list') ?? progress);
  } else {
    window.addEventListener('resize', () => {
      centerCurrentStep('auto');
    });
  }
}

export function initSetupWizard(): void {
  const root = qs<HTMLElement>('#zippio-setup-wizard');
  if (!root) {
    return;
  }

  root.classList.add('zippio-setup-wizard--ready');
  bindSkipConfirmation(root);
  bindProgressSlider(root);
  focusStepTitle(root);
}

export {};
