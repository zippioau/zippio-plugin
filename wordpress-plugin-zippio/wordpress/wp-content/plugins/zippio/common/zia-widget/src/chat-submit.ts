import { sendPluginMessage } from './plugin-boot';
import { sendWebsiteMessage } from './website-boot';
import type { ZiaAttachmentStack } from './attachments';
import type { AppendZiaMessage } from './widget-transcript';
import { formatScreenshotsAttached, pushChatHistoryTurn } from './widget-utils';
import type { ZiaChatTurn, ZiaHandoff, ZiaWidgetConfig } from './types';

export type ZiaChatSubmitController = {
  submit: () => Promise<void>;
};

export function createZiaChatSubmit(options: {
  config: ZiaWidgetConfig;
  input: HTMLTextAreaElement;
  send: HTMLButtonElement;
  attach: HTMLButtonElement;
  attachments: ZiaAttachmentStack;
  appendMessage: AppendZiaMessage;
  history: ZiaChatTurn[];
  applyHandoff: (handoff: ZiaHandoff | null) => void;
  isComposerEnabled: boolean;
  getSending: () => boolean;
  setSending: (value: boolean) => void;
  setTypingVisible: (visible: boolean) => void;
}): ZiaChatSubmitController {
  const {
    config,
    input,
    send,
    attach,
    attachments,
    appendMessage,
    history,
    applyHandoff,
    isComposerEnabled,
    getSending,
    setSending,
    setTypingVisible,
  } = options;

  const submit = async (): Promise<void> => {
    if (!isComposerEnabled || getSending()) {
      return;
    }

    const text = input.value.trim();
    const screenshots = attachments.getFiles();
    if (text === '' && screenshots.length === 0) {
      return;
    }

    setSending(true);
    send.disabled = true;
    send.setAttribute('aria-label', config.labels.sending);
    send.setAttribute('aria-busy', 'true');
    input.disabled = true;
    attach.disabled = true;
    attachments.setRemoveButtonsDisabled(true);

    const attachmentNote =
      screenshots.length === 1
        ? config.labels.screenshotAttached
        : screenshots.length > 1
          ? formatScreenshotsAttached(config.labels.screenshotsAttached, screenshots.length)
          : '';
    const userLine = text !== '' ? text : attachmentNote !== '' ? attachmentNote : config.labels.screenshotAttached;
    const displayLine = text !== '' && attachmentNote !== '' ? `${text} (${attachmentNote})` : userLine;
    appendMessage('user', displayLine);
    pushChatHistoryTurn(history, { role: 'user', content: userLine });
    input.value = '';
    attachments.clear();

    setTypingVisible(true);

    try {
      const chatResult =
        config.mode === 'website'
          ? await sendWebsiteMessage(config, text, history.slice(0, -1), screenshots)
          : await sendPluginMessage(config, text, history.slice(0, -1), screenshots);
      appendMessage('assistant', chatResult.reply);
      pushChatHistoryTurn(history, { role: 'assistant', content: chatResult.reply });
      applyHandoff(chatResult.handoff);
    } catch (error) {
      const message = error instanceof Error ? error.message : config.labels.errorGeneric;
      appendMessage('assistant', message);
    } finally {
      setTypingVisible(false);
      setSending(false);
      send.disabled = false;
      send.setAttribute('aria-label', config.labels.send);
      send.removeAttribute('aria-busy');
      attach.disabled = !isComposerEnabled;
      input.disabled = false;
      input.focus();
    }
  };

  return { submit };
}