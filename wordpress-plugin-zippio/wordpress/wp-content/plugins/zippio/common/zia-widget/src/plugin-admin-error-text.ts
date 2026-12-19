function isVisibleAdminElement(element: HTMLElement): boolean {
  if (element.hidden) {
    return false;
  }

  if (element.closest('.zippio-zia-root') !== null) {
    return false;
  }

  const style = window.getComputedStyle(element);
  if (style.display === 'none' || style.visibility === 'hidden') {
    return false;
  }

  if (typeof element.checkVisibility === 'function') {
    return element.checkVisibility();
  }

  return element.getClientRects().length > 0 || element.isConnected;
}

function normalizeNoticeText(notice: HTMLElement): string {
  return notice.textContent?.replace(/\s+/g, ' ').trim() ?? '';
}

/**
 * Reads visible wizard/settings error copy from the current Zippio admin screen.
 */
export function readVisibleZippioAdminErrorText(): string {
  const adminRoot = document.querySelector<HTMLElement>('.wrap.zippio-admin, .zippio-admin.wrap');
  if (!adminRoot) {
    return '';
  }

  const parts: string[] = [];

  adminRoot.querySelectorAll<HTMLElement>('.notice-error').forEach((notice) => {
    if (!isVisibleAdminElement(notice)) {
      return;
    }

    const text = normalizeNoticeText(notice);
    if (text !== '') {
      parts.push(text);
    }
  });

  adminRoot.querySelectorAll<HTMLElement>('[id$="-status"]').forEach((statusEl) => {
    if (!isVisibleAdminElement(statusEl)) {
      return;
    }

    if (statusEl.style.color !== 'red') {
      return;
    }

    const text = normalizeNoticeText(statusEl);
    if (text !== '') {
      parts.push(text);
    }
  });

  return parts.join('\n');
}