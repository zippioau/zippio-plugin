import { PREVIEW_FORM_SELECTOR } from './preview-styles';

const CONTAINER_ROOT_PATTERN = /^\.zippio-container(?=[:.#[>+~\s,]|$)/;

export function scopeSelectorPart(part: string, scope: string): string {
  const trimmed = part.trim();
  if (trimmed === '') {
    return '';
  }

  if (trimmed === '&') {
    return scope;
  }

  if (CONTAINER_ROOT_PATTERN.test(trimmed)) {
    return trimmed.replace(/^\.zippio-container/, scope);
  }

  return `${scope} ${trimmed}`;
}

export function scopeSelectorList(selector: string, scope: string): string {
  return selector
    .split(',')
    .map((part) => scopeSelectorPart(part, scope))
    .filter((part) => part !== '')
    .join(', ');
}

const GROUPING_AT_RULE_PATTERN = /^@(?:media|supports|container|layer)\b/i;

function findMatchingBrace(css: string, open: number): number {
  let depth = 0;

  for (let index = open; index < css.length; index += 1) {
    if (css[index] === '{') {
      depth += 1;
    } else if (css[index] === '}') {
      depth -= 1;
      if (depth === 0) {
        return index;
      }
    }
  }

  return -1;
}

function scopeCssRules(css: string, scope: string): string[] {
  const rules: string[] = [];
  let cursor = 0;

  while (cursor < css.length) {
    const open = css.indexOf('{', cursor);
    if (open === -1) {
      break;
    }

    const close = findMatchingBrace(css, open);
    if (close === -1) {
      break;
    }

    const prelude = (css.slice(cursor, open).split(/[;}]/).pop() ?? '').trim();
    const body = css.slice(open + 1, close).trim();
    cursor = close + 1;

    if (prelude === '' || body === '') {
      continue;
    }

    if (prelude.startsWith('@')) {
      if (GROUPING_AT_RULE_PATTERN.test(prelude)) {
        const inner = scopeCssRules(body, scope);
        if (inner.length > 0) {
          rules.push(`${prelude} {\n${inner.join('\n')}\n}`);
        }
      } else {
        rules.push(`${prelude} { ${body} }`);
      }

      continue;
    }

    rules.push(`${scopeSelectorList(prelude, scope)} { ${body} }`);
  }

  return rules;
}

export function scopeCustomCss(css: string, scope: string = PREVIEW_FORM_SELECTOR): string {
  const trimmed = css.replace(/\/\*[\s\S]*?\*\//g, '').trim();
  if (trimmed === '') {
    return '';
  }

  if (!trimmed.includes('{')) {
    return `${scope} {\n${trimmed}\n}\n`;
  }

  return scopeCssRules(trimmed, scope).join('\n');
}

export const APPEARANCE_CUSTOM_CSS_STYLE_ID = 'zippio-appearance-custom-css';

export function applyAppearanceCustomCss(host: ParentNode, customCss: string): void {
  const scoped = scopeCustomCss(customCss);
  const existing = host.querySelector<HTMLStyleElement>(`#${APPEARANCE_CUSTOM_CSS_STYLE_ID}`);

  if (scoped === '') {
    existing?.remove();
    return;
  }

  const styleEl = existing ?? document.createElement('style');
  if (!existing) {
    styleEl.id = APPEARANCE_CUSTOM_CSS_STYLE_ID;
    host.appendChild(styleEl);
  }

  styleEl.textContent = scoped;
}
