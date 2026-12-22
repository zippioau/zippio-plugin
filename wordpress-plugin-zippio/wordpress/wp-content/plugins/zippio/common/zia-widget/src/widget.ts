import { createZiaWidgetMarkup } from './markup';
import { ZIA_PANEL_OPEN_EVENT } from './widget-constants';
import { wireWidget } from './wire-widget';
import type { ZiaWidgetConfig } from './types';

export function createZiaWidgetRoot(config: ZiaWidgetConfig): HTMLElement {
  const root = document.createElement('div');
  root.className = 'zippio-zia-root';
  root.innerHTML = createZiaWidgetMarkup(config);
  wireWidget(root, config);
  return root;
}

export function mountZiaWidget(config: ZiaWidgetConfig, target: ParentNode = document.body): HTMLElement {
  const root = createZiaWidgetRoot(config);
  target.append(root);
  return root;
}

export function openZiaWidgetPanel(root: HTMLElement): void {
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  if (!panel || !launcher) {
    return;
  }

  const wasHidden = panel.hidden;
  panel.classList.remove('zippio-zia-panel--hidden');
  panel.hidden = false;
  launcher.setAttribute('aria-expanded', 'true');
  if (wasHidden) {
    root.dispatchEvent(new CustomEvent(ZIA_PANEL_OPEN_EVENT));
  }
}