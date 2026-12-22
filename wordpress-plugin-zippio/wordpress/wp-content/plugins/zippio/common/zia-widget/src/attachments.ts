import { assertScreenshotFile, ZIA_SCREENSHOT_MAX_COUNT } from './screenshot';

type PendingAttachment = {
  id: string;
  file: File;
  previewUrl: string;
};

export type ZiaScreenshotAddFeedback = {
  onInvalid: () => void;
  onLimitExceeded: () => void;
};

export type ZiaAttachmentStack = {
  clear: () => void;
  getFiles: () => File[];
  addFiles: (files: File[], feedback: ZiaScreenshotAddFeedback) => Promise<void>;
  setRemoveButtonsDisabled: (disabled: boolean) => void;
};

export function createZiaAttachmentStack(
  attachmentPreviews: HTMLElement,
  getSending: () => boolean,
): ZiaAttachmentStack {
  let pendingAttachments: PendingAttachment[] = [];
  let attachmentIdCounter = 0;

  const clear = (): void => {
    for (const attachment of pendingAttachments) {
      URL.revokeObjectURL(attachment.previewUrl);
    }
    pendingAttachments = [];
    attachmentPreviews.replaceChildren();
    attachmentPreviews.hidden = true;
    attachmentPreviews.classList.add('zippio-zia-composer__previews--hidden');
  };

  const renderAttachmentPreviews = (): void => {
    attachmentPreviews.replaceChildren();
    if (pendingAttachments.length === 0) {
      attachmentPreviews.hidden = true;
      attachmentPreviews.classList.add('zippio-zia-composer__previews--hidden');
      return;
    }

    attachmentPreviews.hidden = false;
    attachmentPreviews.classList.remove('zippio-zia-composer__previews--hidden');
    const sending = getSending();
    for (const attachment of pendingAttachments) {
      const item = document.createElement('figure');
      item.className = 'zippio-zia-composer__preview';
      item.dataset.attachmentId = attachment.id;

      const image = document.createElement('img');
      image.className = 'zippio-zia-composer__preview-img';
      image.src = attachment.previewUrl;
      image.alt = '';
      image.decoding = 'async';
      item.append(image);

      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'zippio-zia-composer__preview-remove';
      remove.setAttribute('aria-label', 'Remove attachment');
      remove.textContent = '×';
      remove.disabled = sending;
      remove.addEventListener('click', () => {
        if (getSending()) {
          return;
        }
        const index = pendingAttachments.findIndex((entry) => entry.id === attachment.id);
        if (index === -1) {
          return;
        }
        URL.revokeObjectURL(pendingAttachments[index]?.previewUrl ?? '');
        pendingAttachments.splice(index, 1);
        renderAttachmentPreviews();
      });
      item.append(remove);

      attachmentPreviews.append(item);
    }
  };

  const getFiles = (): File[] => pendingAttachments.map((attachment) => attachment.file);

  const addFiles = async (files: File[], feedback: ZiaScreenshotAddFeedback): Promise<void> => {
    let limitExceeded = false;

    for (const file of files) {
      if (pendingAttachments.length >= ZIA_SCREENSHOT_MAX_COUNT) {
        limitExceeded = true;
        continue;
      }

      try {
        assertScreenshotFile(file);
        const previewUrl = URL.createObjectURL(file);
        attachmentIdCounter += 1;
        pendingAttachments.push({
          id: `attachment-${attachmentIdCounter}`,
          file,
          previewUrl,
        });
      } catch {
        feedback.onInvalid();
      }
    }

    if (limitExceeded) {
      feedback.onLimitExceeded();
    }

    renderAttachmentPreviews();
  };

  const setRemoveButtonsDisabled = (disabled: boolean): void => {
    for (const remove of attachmentPreviews.querySelectorAll<HTMLButtonElement>('.zippio-zia-composer__preview-remove')) {
      remove.disabled = disabled;
    }
  };

  return {
    clear,
    getFiles,
    addFiles,
    setRemoveButtonsDisabled,
  };
}