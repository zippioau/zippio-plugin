const lastActionsFooterHeight = new WeakMap<HTMLElement, number>();

export function isDesktopFloatingPanel(panel: HTMLElement): boolean {
  const isNarrowViewport = window.matchMedia?.('(max-width: 767px)')?.matches ?? false;
  if (isNarrowViewport) {
    return false;
  }

  return getComputedStyle(panel).position === 'absolute';
}

export function getPanelMaxHeightPx(panel: HTMLElement): number {
  const maxHeight = getComputedStyle(panel).maxHeight;
  if (maxHeight === 'none') {
    return window.innerHeight;
  }

  const parsed = Number.parseFloat(maxHeight);
  if (Number.isFinite(parsed) && parsed > 0) {
    return parsed;
  }

  return Math.min(520, window.innerHeight - 120);
}

function parsePanelMinHeightPx(panel: HTMLElement): number {
  const minHeight = panel.style.minHeight;
  if (!minHeight) {
    return 0;
  }

  const parsed = Number.parseFloat(minHeight);
  return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
}

export type SyncPanelMinHeightForActionsOptions = {
  wasVisible: boolean;
  isVisible: boolean;
  panelHeightBeforeShow?: number;
  footerHeightBeforeHide?: number;
};

/**
 * When the actions footer appears, grow the panel (up to max-height) so the transcript
 * body does not shrink; release that space when the footer hides or shrinks.
 */
export function syncPanelMinHeightForActionsFooter(
  panel: HTMLElement,
  actionsFooter: HTMLElement,
  options: SyncPanelMinHeightForActionsOptions,
): void {
  if (!isDesktopFloatingPanel(panel)) {
    panel.style.removeProperty('min-height');
    lastActionsFooterHeight.delete(actionsFooter);
    return;
  }

  const { wasVisible, isVisible, panelHeightBeforeShow, footerHeightBeforeHide } = options;
  const maxCap = getPanelMaxHeightPx(panel);

  if (!isVisible && wasVisible) {
    const released =
      footerHeightBeforeHide ?? lastActionsFooterHeight.get(actionsFooter) ?? actionsFooter.offsetHeight;
    const currentMin = parsePanelMinHeightPx(panel);
    const baseline = currentMin > 0 ? currentMin : panel.offsetHeight;
    const nextMin = baseline - released;

    if (nextMin <= 0) {
      panel.style.removeProperty('min-height');
    } else {
      panel.style.minHeight = `${nextMin}px`;
    }

    lastActionsFooterHeight.delete(actionsFooter);
    return;
  }

  if (!isVisible) {
    lastActionsFooterHeight.delete(actionsFooter);
    return;
  }

  const footerHeight = actionsFooter.offsetHeight;
  const previousFooterHeight = wasVisible ? (lastActionsFooterHeight.get(actionsFooter) ?? footerHeight) : 0;
  lastActionsFooterHeight.set(actionsFooter, footerHeight);

  let growth = 0;
  if (!wasVisible) {
    growth = footerHeight;
  } else if (footerHeight > previousFooterHeight) {
    growth = footerHeight - previousFooterHeight;
  }

  if (growth <= 0) {
    return;
  }

  const panelBaseline = Math.max(
    parsePanelMinHeightPx(panel),
    panelHeightBeforeShow ?? panel.offsetHeight,
  );
  const nextMin = Math.min(panelBaseline + growth, maxCap);
  panel.style.minHeight = `${nextMin}px`;
}