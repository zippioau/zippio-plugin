import type { ZiaChatTurn } from './types';

export type AppendZiaMessage = (role: ZiaChatTurn['role'], content: string) => void;

export function createTranscriptAppender(
  transcript: HTMLElement,
  panelBody: HTMLElement,
): AppendZiaMessage {
  return (role, content) => {
    const item = document.createElement('article');
    item.className = `zippio-zia-message zippio-zia-message--${role}`;

    const body = document.createElement('div');
    body.className =
      role === 'user' ? 'zippio-zia-message__body zippio-zia-message__body--user' : 'zippio-zia-message__body';
    body.textContent = content;
    item.append(body);
    transcript.append(item);
    panelBody.scrollTop = panelBody.scrollHeight;
  };
}