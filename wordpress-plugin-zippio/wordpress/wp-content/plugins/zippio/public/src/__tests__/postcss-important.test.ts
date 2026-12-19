import postcss from 'postcss';
import { describe, expect, it } from 'vitest';
import zippioImportant from '../../postcss-zippio-important.mjs';

describe('postcss-zippio-important', () => {
  it('marks every declaration as important', async () => {
    const input = '.zippio-container { display: flex; color: red; }';
    const result = await postcss([zippioImportant()]).process(input, { from: undefined });

    expect(result.css).toBe('.zippio-container { display: flex !important; color: red !important; }');
  });

  it('does not duplicate an existing important flag', async () => {
    const input = '.flatpickr-calendar { box-shadow: none !important; }';
    const result = await postcss([zippioImportant()]).process(input, { from: undefined });

    expect(result.css).toBe('.flatpickr-calendar { box-shadow: none !important; }');
  });

  it('does not mark @keyframes declarations as important', async () => {
    const input = '@keyframes cc_spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
    const result = await postcss([zippioImportant()]).process(input, { from: undefined });

    expect(result.css).toBe(
      '@keyframes cc_spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }',
    );
  });
});