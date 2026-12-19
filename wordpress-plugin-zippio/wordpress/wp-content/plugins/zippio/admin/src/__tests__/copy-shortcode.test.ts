import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initCopyShortcode } from '../copy-shortcode';

const COPIED_CLASS = 'zippio-shortcode__code--copied';
const COPIED_LABEL = 'Shortcode copied';
const COPY_LABEL = 'Copy shortcode';
const RESET_MS = 1500;

function escapeAttr(value: string): string {
  return value.replace(/"/g, '&quot;');
}

function createShortcodeElement(copyText?: string): string {
  const content = copyText ?? '[zippio-form id="1"]';
  const dataAttr =
    copyText === undefined ? '' : `data-copy-text="${escapeAttr(copyText)}"`;

  return `
    <code
      class="zippio-shortcode__code"
      ${dataAttr}
      role="button"
      tabindex="0"
      aria-label="${COPY_LABEL}"
      title="${COPY_LABEL}"
    >${content}</code>
  `;
}

describe('initCopyShortcode', () => {
  let writeTextMock: ReturnType<typeof vi.fn<(text: string) => Promise<void>>>;
  let execCommandMock: ReturnType<typeof vi.fn<(command: string) => boolean>>;

  beforeEach(() => {
    writeTextMock = vi.fn().mockResolvedValue(undefined);
    execCommandMock = vi.fn().mockReturnValue(true);

    Object.defineProperty(navigator, 'clipboard', {
      configurable: true,
      value: { writeText: writeTextMock },
    });

    document.execCommand = execCommandMock;
  });

  afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
    document.body.innerHTML = '';
  });

  it('copies text from data-copy-text via the Clipboard API', async () => {
    const shortcode = '[zippio-form id="42"]';
    document.body.innerHTML = createShortcodeElement(shortcode);

    initCopyShortcode();
    document.querySelector<HTMLElement>('.zippio-shortcode__code')!.click();

    await vi.waitFor(() => {
      expect(writeTextMock).toHaveBeenCalledWith(shortcode);
    });
    expect(execCommandMock).not.toHaveBeenCalled();
  });

  it('shows copied feedback after a successful copy', async () => {
    const shortcode = '[zippio-form id="1"]';
    document.body.innerHTML = createShortcodeElement(shortcode);

    initCopyShortcode();
    const element = document.querySelector<HTMLElement>('.zippio-shortcode__code')!;

    element.click();

    await vi.waitFor(() => {
      expect(element.classList.contains(COPIED_CLASS)).toBe(true);
    });
    expect(element.textContent).toBe(COPIED_LABEL);
    expect(element.getAttribute('aria-label')).toBe(COPIED_LABEL);
    expect(element.getAttribute('title')).toBe(COPIED_LABEL);
  });

  it('resets copied feedback after the timeout', async () => {
    vi.useFakeTimers();

    const shortcode = '[zippio-form id="1"]';
    document.body.innerHTML = createShortcodeElement(shortcode);

    initCopyShortcode();
    const element = document.querySelector<HTMLElement>('.zippio-shortcode__code')!;

    element.click();
    await vi.waitFor(() => {
      expect(element.classList.contains(COPIED_CLASS)).toBe(true);
    });

    await vi.advanceTimersByTimeAsync(RESET_MS);

    expect(element.classList.contains(COPIED_CLASS)).toBe(false);
    expect(element.textContent).toBe(shortcode);
    expect(element.getAttribute('aria-label')).toBe(COPY_LABEL);
    expect(element.getAttribute('title')).toBe(COPY_LABEL);
  });

  it('falls back to execCommand when the Clipboard API rejects', async () => {
    writeTextMock.mockRejectedValue(new Error('denied'));

    const shortcode = '[zippio-form id="99"]';
    document.body.innerHTML = createShortcodeElement(shortcode);

    initCopyShortcode();
    document.querySelector<HTMLElement>('.zippio-shortcode__code')!.click();

    await vi.waitFor(() => {
      expect(execCommandMock).toHaveBeenCalledWith('copy');
    });
    expect(writeTextMock).toHaveBeenCalledWith(shortcode);
  });

  it('falls back to execCommand when clipboard is unavailable', async () => {
    Object.defineProperty(navigator, 'clipboard', {
      configurable: true,
      value: undefined,
    });

    document.body.innerHTML = createShortcodeElement('[zippio-form id="5"]');

    initCopyShortcode();
    document.querySelector<HTMLElement>('.zippio-shortcode__code')!.click();

    await vi.waitFor(() => {
      expect(execCommandMock).toHaveBeenCalledWith('copy');
    });
    expect(writeTextMock).not.toHaveBeenCalled();
  });

  it('does not show feedback when both copy paths fail', async () => {
    writeTextMock.mockRejectedValue(new Error('denied'));
    execCommandMock.mockReturnValue(false);

    const shortcode = '[zippio-form id="1"]';
    document.body.innerHTML = createShortcodeElement(shortcode);

    initCopyShortcode();
    const element = document.querySelector<HTMLElement>('.zippio-shortcode__code')!;

    element.click();

    await vi.waitFor(() => {
      expect(execCommandMock).toHaveBeenCalledWith('copy');
    });
    expect(element.classList.contains(COPIED_CLASS)).toBe(false);
    expect(element.textContent).toBe(shortcode);
    expect(element.getAttribute('aria-label')).toBe(COPY_LABEL);
    expect(element.getAttribute('title')).toBe(COPY_LABEL);
  });

  it('ignores elements without data-copy-text', async () => {
    document.body.innerHTML = createShortcodeElement();

    initCopyShortcode();
    document.querySelector<HTMLElement>('.zippio-shortcode__code')!.click();

    await Promise.resolve();

    expect(writeTextMock).not.toHaveBeenCalled();
    expect(execCommandMock).not.toHaveBeenCalled();
  });

  it('wires multiple shortcode elements independently', async () => {
    document.body.innerHTML = `
      ${createShortcodeElement('[zippio-form id="1"]')}
      ${createShortcodeElement('[zippio-form id="2"]')}
    `;

    initCopyShortcode();
    const elements = document.querySelectorAll<HTMLElement>('.zippio-shortcode__code');

    elements[1].click();

    await vi.waitFor(() => {
      expect(writeTextMock).toHaveBeenCalledWith('[zippio-form id="2"]');
      expect(elements[1].classList.contains(COPIED_CLASS)).toBe(true);
    });
    expect(writeTextMock).toHaveBeenCalledTimes(1);
    expect(elements[0].classList.contains(COPIED_CLASS)).toBe(false);
  });
});
