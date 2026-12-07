import { describe, expect, it } from 'vitest';
import { MINIMAL_PRESET } from '../appearance/presets';
import {
  applyBrandToPreset,
  darkenBrandHex,
  normalizeBrandHex,
  readableText,
} from '../appearance/brand';

describe('normalizeBrandHex', () => {
  it('expands and uppercases #RGB', () => {
    expect(normalizeBrandHex('#abc')).toBe('#AABBCC');
    expect(normalizeBrandHex('#E07A2F')).toBe('#E07A2F');
  });

  it('rejects invalid values', () => {
    const invalid = ['', '#abcd', '#AABBCCDD', 'rgb(0, 0, 0)', 'red', 'E07A2F', '#gggggg'];
    for (const value of invalid) {
      expect(normalizeBrandHex(value)).toBeNull();
    }
  });
});

describe('darkenBrandHex', () => {
  it('matches architecture decision fixtures', () => {
    expect(darkenBrandHex('#000000')).toBe('#000000');
    expect(darkenBrandHex('#E07A2F')).toBe('#B86427');
    expect(darkenBrandHex('#FFFFFF')).toBe('#D1D1D1');
  });
});

describe('readableText', () => {
  it('matches architecture decision fixtures', () => {
    expect(readableText('#000000')).toBe('#FFFFFF');
    expect(readableText('#FFFFFF')).toBe('#000000');
    expect(readableText('#E07A2F')).toBe('#000000');
    expect(readableText('#B86427')).toBe('#000000');
    expect(readableText('#0F6E6E')).toBe('#FFFFFF');
  });
});

describe('applyBrandToPreset', () => {
  it('updates driven color roles and leaves structural tokens unchanged', () => {
    const before = structuredClone(MINIMAL_PRESET);
    const after = applyBrandToPreset(before, '#E07A2F');

    expect(after.styles.borderRadius).toBe(before.styles.borderRadius);
    expect(after.styles.fieldGap).toBe(before.styles.fieldGap);
    expect(after.styles.boxShadow).toBe(before.styles.boxShadow);
    expect(after.styles.frameBorderColor).toBe(before.styles.frameBorderColor);
    expect(after.messages).toEqual(before.messages);

    expect(after.buttons.borderRadius).toBe(before.buttons.borderRadius);
    expect(after.buttons.normal).toMatchObject({
      backgroundColor: '#E07A2F',
      borderColor: '#E07A2F',
      textColor: '#000000',
    });
    expect(after.buttons.hover).toMatchObject({
      backgroundColor: '#B86427',
      borderColor: '#B86427',
      textColor: '#000000',
    });
    expect(after.buttons.active).toMatchObject({
      backgroundColor: '#B86427',
      borderColor: '#B86427',
      textColor: '#000000',
    });

    expect(after.fields.borderColor).toBe(before.fields.borderColor);
    expect(after.fields.placeholderColor).toBe(before.fields.placeholderColor);
    expect(after.fields.active.borderColor).toBe('#E07A2F');
    expect(after.fields.active.textColor).toBe('#E07A2F');
    expect(after.calendar.selectedDayBackground).toBe('#E07A2F');
    expect(after.calendar.selectedDayColor).toBe('#000000');
  });

  it('uses white text on teal brand color', () => {
    const after = applyBrandToPreset(structuredClone(MINIMAL_PRESET), '#0F6E6E');

    expect(after.buttons.normal.textColor).toBe('#FFFFFF');
    expect(after.buttons.hover.textColor).toBe('#FFFFFF');
  });
});