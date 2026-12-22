import type { ZiaChatTurn, ZiaWidgetConfig } from './types';

export type AppendZiaMessage = (role: ZiaChatTurn['role'], content: string) => void;

export function createTranscriptAppender(
  config: ZiaWidgetConfig,
  transcript: HTMLElement,
  panelBody: HTMLElement,
): AppendZiaMessage {
  return (role, content) => {
    const item = document.createElement('article');
    item.className = `zippio-zia-message zippio-zia-message--${role}`;

    if (role === 'assistant') {
      const photo = document.createElement('img');
      photo.className = 'zippio-zia-message__photo';
      photo.src = config.photoUrl;
      photo.alt = '';
      photo.width = 32;
      photo.height = 32;
      photo.decoding = 'async';
      item.append(photo);
    }

    const body = document.createElement('div');
    body.className =
      role === 'user' ? 'zippio-zia-message__body zippio-zia-message__body--user' : 'zippio-zia-message__body';
    body.textContent = content;
    item.append(body);
    transcript.append(item);
    panelBody.scrollTop = panelBody.scrollHeight;
  };
}