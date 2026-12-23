import { formatAssistantReplyForDisplay } from './format-assistant-reply';
import type { ZiaChatTurn } from './types';

export type AppendZiaMessage = (role: ZiaChatTurn['role'], content: string) => HTMLElement;

export type ZiaTranscript = {
  appendMessage: AppendZiaMessage;
  setTypingVisible: (visible: boolean) => void;
  getHandoffAnchorMessage: () => HTMLElement | null;
  getOrphanActionsRow: () => HTMLElement;
  scrollTranscriptToBottom: () => void;
};

export function createZiaTranscript(
  transcript: HTMLElement,
  panelBody: HTMLElement,
  typingAriaLabel: string,
): ZiaTranscript {
  let typingMessage: HTMLElement | null = null;

  const orphanActionsRow = document.createElement('div');
  orphanActionsRow.className =
    'zippio-zia-transcript__orphan-actions zippio-zia-message__actions zippio-zia-transcript__orphan-actions--hidden';
  orphanActionsRow.hidden = true;
  transcript.append(orphanActionsRow);

  const scrollTranscriptToBottom = (): void => {
    panelBody.scrollTop = panelBody.scrollHeight;
  };

  const getHandoffAnchorMessage = (): HTMLElement | null => {
    const messages = transcript.querySelectorAll<HTMLElement>(
      '.zippio-zia-message--assistant:not(.zippio-zia-message--typing)',
    );
    if (messages.length === 0) {
      return null;
    }

    return messages[messages.length - 1] ?? null;
  };

  const getOrphanActionsRow = (): HTMLElement => {
    orphanActionsRow.hidden = false;
    orphanActionsRow.classList.remove('zippio-zia-transcript__orphan-actions--hidden');
    return orphanActionsRow;
  };

  const setTypingVisible = (visible: boolean): void => {
    if (!visible) {
      typingMessage?.remove();
      typingMessage = null;
      return;
    }

    if (typingMessage?.isConnected) {
      return;
    }

    const item = document.createElement('article');
    item.className = 'zippio-zia-message zippio-zia-message--assistant zippio-zia-message--typing';
    item.setAttribute('aria-busy', 'true');

    const body = document.createElement('div');
    body.className = 'zippio-zia-message__body';

    const typing = document.createElement('span');
    typing.className = 'zippio-zia-typing';
    typing.setAttribute('role', 'status');
    typing.setAttribute('aria-label', typingAriaLabel);

    for (let index = 0; index < 3; index += 1) {
      const dot = document.createElement('span');
      dot.className = 'zippio-zia-typing__dot';
      dot.setAttribute('aria-hidden', 'true');
      typing.append(dot);
    }

    body.append(typing);
    item.append(body);
    transcript.append(item);
    typingMessage = item;
    scrollTranscriptToBottom();
  };

  const appendMessage: AppendZiaMessage = (role, content) => {
    const item = document.createElement('article');
    item.className = `zippio-zia-message zippio-zia-message--${role}`;

    const body = document.createElement('div');
    body.className =
      role === 'user' ? 'zippio-zia-message__body zippio-zia-message__body--user' : 'zippio-zia-message__body';
    body.textContent = role === 'assistant' ? formatAssistantReplyForDisplay(content) : content;
    item.append(body);
    transcript.append(item);
    scrollTranscriptToBottom();
    return item;
  };

  return {
    appendMessage,
    setTypingVisible,
    getHandoffAnchorMessage,
    getOrphanActionsRow,
    scrollTranscriptToBottom,
  };
}