export type WebsiteWidgetBootFailureOptions = {
  launcherLabel: string;
  message: string;
  photoUrl: string;
  diagnostic?: string;
};

function escapeHtml(value: string): string {
  return value
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

function escapeAttr(value: string): string {
  return escapeHtml(value);
}

export function formatWebsiteBootDiagnostic(error: unknown, proxyBaseUrl: string): string {
  const lines: string[] = [];
  if (proxyBaseUrl.trim() !== '') {
    lines.push(`Proxy: ${proxyBaseUrl.trim()}`);
  }
  if (error instanceof Error && error.message.trim() !== '') {
    lines.push(error.message.trim());
  } else if (error !== undefined && error !== null) {
    lines.push(String(error));
  }
  return lines.join('\n');
}

export function mountWebsiteWidgetBootFailure(
  options: WebsiteWidgetBootFailureOptions,
  target: ParentNode = document.body,
): HTMLElement {
  const root = document.createElement('div');
  root.className = 'zippio-zia-root zippio-zia-root--boot-failure';

  const diagnosticBlock =
    options.diagnostic !== undefined && options.diagnostic.trim() !== ''
      ? `<p class="zippio-zia-boot-failure__diagnostic">${escapeHtml(options.diagnostic)}</p>`
      : '';

  root.innerHTML = `
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${escapeHtml(options.launcherLabel)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${escapeAttr(options.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia AI</span>
        </div>
        <button type="button" class="zippio-zia-panel__close" aria-label="Close chat">×</button>
      </header>
      <div class="zippio-zia-panel__body">
        <p class="zippio-zia-boot-failure__message">${escapeHtml(options.message)}</p>
        ${diagnosticBlock}
      </div>
    </section>
  `;

  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const close = root.querySelector<HTMLButtonElement>('.zippio-zia-panel__close');

  if (launcher && panel && close) {
    const setOpen = (open: boolean): void => {
      panel.classList.toggle('zippio-zia-panel--hidden', !open);
      panel.hidden = !open;
      launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    launcher.addEventListener('click', () => {
      setOpen(panel.hidden);
    });

    close.addEventListener('click', () => {
      setOpen(false);
    });
  }

  target.append(root);
  return root;
}