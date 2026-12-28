import { vi } from 'vitest';

Object.defineProperty(window, 'matchMedia', {
  writable: true,
  value: vi.fn().mockImplementation((query: string) => ({
    matches: false,
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })),
});

/** jsdom may not implement CSS.escape; submission uses it for safe name selectors. */
if (typeof globalThis.CSS === 'undefined' || typeof globalThis.CSS.escape !== 'function') {
  const cssEscape = (value: string): string => {
    const str = String(value);
    const length = str.length;
    let index = -1;
    let result = '';
    const firstCodeUnit = str.charCodeAt(0);

    while (++index < length) {
      const codeUnit = str.charCodeAt(index);
      if (codeUnit === 0x0) {
        result += '\uFFFD';
        continue;
      }
      if (
        (codeUnit >= 0x1 && codeUnit <= 0x1f) ||
        codeUnit === 0x7f ||
        (index === 0 && codeUnit >= 0x30 && codeUnit <= 0x39) ||
        (index === 1 && codeUnit >= 0x30 && codeUnit <= 0x39 && firstCodeUnit === 0x2d)
      ) {
        result += `\\${codeUnit.toString(16)} `;
        continue;
      }
      if (
        index === 0 &&
        codeUnit === 0x2d &&
        length === 1
      ) {
        result += `\\${str.charAt(index)}`;
        continue;
      }
      if (
        codeUnit >= 0x80 ||
        codeUnit === 0x2d ||
        codeUnit === 0x5f ||
        (codeUnit >= 0x30 && codeUnit <= 0x39) ||
        (codeUnit >= 0x41 && codeUnit <= 0x5a) ||
        (codeUnit >= 0x61 && codeUnit <= 0x7a)
      ) {
        result += str.charAt(index);
        continue;
      }
      result += `\\${str.charAt(index)}`;
    }

    return result;
  };

  Object.defineProperty(globalThis, 'CSS', {
    writable: true,
    configurable: true,
    value: { ...(globalThis.CSS as object | undefined), escape: cssEscape },
  });
}

if (typeof Element.prototype.scrollIntoView !== 'function') {
  Element.prototype.scrollIntoView = vi.fn();
}