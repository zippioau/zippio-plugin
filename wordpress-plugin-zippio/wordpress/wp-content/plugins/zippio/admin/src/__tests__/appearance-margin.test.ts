import { describe, expect, it } from 'vitest';
import { applyControlChange } from '../appearance/controls';
import { FORM_APPEARANCE_DEFAULTS } from '../appearance/defaults';
import {
  marginForAlignment,
  marginToCssVars,
  resolveGeneralMargin,
} from '../appearance/box-spacing';
import { settingsToCssVars } from '../appearance/preview-styles';
import { EMPTY_BOX_SPACING } from './appearance-test-helpers';

describe('box spacing / margin helpers', () => {
  it('resolves empty margin from alignment and keeps explicit values', () => {
    expect(resolveGeneralMargin(EMPTY_BOX_SPACING, 'center')).toEqual(marginForAlignment('center'));
    expect(resolveGeneralMargin({ top: '12px', right: 'auto', bottom: '12px', left: 'auto' }, 'left')).toEqual({
      top: '12px',
      right: 'auto',
      bottom: '12px',
      left: 'auto',
    });
  });

  it('maps margin to a single CSS variable with alignment fallback', () => {
    expect(
      marginToCssVars({ top: '24px', right: '32px', bottom: '24px', left: '32px' }, 'left'),
    ).toEqual({
      '--zippio-container-margin': '24px 32px 24px 32px',
    });

    expect(marginToCssVars(EMPTY_BOX_SPACING, 'center')).toEqual({
      '--zippio-container-margin': '0 auto 0 auto',
    });
  });

  it('syncs margin when alignment changes', () => {
    const next = applyControlChange(FORM_APPEARANCE_DEFAULTS, 'general.alignment', 'right');

    expect(next.general.alignment).toBe('right');
    expect(next.general.margin).toEqual(marginForAlignment('right'));
    expect(settingsToCssVars(next)['--zippio-container-margin']).toBe('0 0 0 auto');
  });
});
