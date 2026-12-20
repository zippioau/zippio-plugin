import { qsa } from './dom';

const COPIED_CLASS = 'zippio-shortcode__code--copied';
const COPIED_LABEL = 'Shortcode copied';
const COPY_LABEL = 'Copy shortcode';
const RESET_MS = 1500;

async function copyText(text: string): Promise<boolean> {
  if (navigator.clipboard?.writeText) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch {
      // Fall through to execCommand fallback.
    }
  }

  const textarea = document.createElement('textarea');
  textarea.value = text;
  textarea.setAttribute('readonly', '');
  textarea.style.position = 'absolute';
  textarea.style.left = '-9999px';
  document.body.appendChild(textarea);
  textarea.select();

  let success: boolean;
  try {
    success = document.execCommand('copy');
  } catch {
    success = false;
  }

  document.body.removeChild(textarea);
  return success;
}

function showCopiedFeedback(element: HTMLElement): void {
  const originalText = element.getAttribute('data-copy-text') ?? '';

  element.classList.add(COPIED_CLASS);
  element.textContent = COPIED_LABEL;
  element.setAttribute('aria-label', COPIED_LABEL);
  element.setAttribute('title', COPIED_LABEL);

  window.setTimeout(() => {
    element.classList.remove(COPIED_CLASS);
    element.textContent = originalText;
    element.setAttribute('aria-label', COPY_LABEL);
    element.setAttribute('title', COPY_LABEL);
  }, RESET_MS);
}

export function initCopyShortcode(): void {
  qsa<HTMLElement>('.zippio-shortcode__code').forEach((element) => {
    const handleCopy = async (): Promise<void> => {
      const text = element.getAttribute('data-copy-text');
      if (!text) {
        return;
      }

      const success = await copyText(text);
      if (success) {
        showCopiedFeedback(element);
      }
    };

    element.addEventListener('click', () => {
      void handleCopy();
    });

    element.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        void handleCopy();
      }
    });
  });
}
