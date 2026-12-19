import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const flatpickrPath = path.join(process.cwd(), 'src/scss/_flatpickr.scss');
const styleScss = readFileSync(stylePath, 'utf-8');
const flatpickrScss = readFileSync(flatpickrPath, 'utf-8');

describe('appearance field chrome in public stylesheet', () => {
  it('rounds messages from --zippio-message-border-radius', () => {
    expect(styleScss).toMatch(/\.zippio-message\s*\{[^}]*border-radius:\s*var\(--zippio-message-border-radius/);
  });

  it('applies configurable input box shadows via css variables', () => {
    expect(styleScss).toMatch(/\.zippio-input\s*\{[^}]*box-shadow:\s*var\(--zippio-input-box-shadow/);
    expect(styleScss).toMatch(/\.zippio-input:hover\s*\{[^}]*--zippio-input-hover-box-shadow/);
    expect(styleScss).toMatch(/\.zippio-input:focus\s*\{[^}]*--zippio-input-active-box-shadow/);
  });

  it('uses container text color at rest and active state colors while focused', () => {
    const inputRule = styleScss.match(/\.zippio-input\s*\{([^}]+)\}/)?.[1] ?? '';
    const focusRule = styleScss.match(/\.zippio-input:focus\s*\{([^}]+)\}/)?.[1] ?? '';

    expect(inputRule).toContain('color: var(--zippio-container-color');
    expect(focusRule).toContain('border-color: var(--zippio-input-active-border-color');
    expect(focusRule).toContain('color: var(--zippio-input-active-color');
  });

  it('styles flatpickr calendar days from appearance calendar css variables', () => {
    expect(flatpickrScss).toMatch(/\.flatpickr-calendar\s*\{[^}]*--zippio-calendar-background/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-hover-background/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-hover-color/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-today-background/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-today-color/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-selected-background/);
    expect(flatpickrScss).toMatch(/--zippio-calendar-day-selected-color/);
  });

  it('matches select selected resting and open active border treatment', () => {
    expect(styleScss).toMatch(/\.zippio-select-selected\s*\{[^}]*color:\s*var\(--zippio-container-color/);
    expect(styleScss).toMatch(
      /\.zippio-select\.zippio-select--opened \.zippio-select-selected\s*\{[^}]*border-color:\s*var\(--zippio-input-active-border-color/,
    );
  });

  it('keeps all select dropdown panels white regardless of field background', () => {
    const dropdownRule = styleScss.match(/\.zippio-select-dropdown\s*\{([^}]+)\}/)?.[1] ?? '';
    expect(dropdownRule).toContain('background-color: var(--zippio-color-white)');
    expect(dropdownRule).not.toContain('--zippio-fields-background');
  });
});