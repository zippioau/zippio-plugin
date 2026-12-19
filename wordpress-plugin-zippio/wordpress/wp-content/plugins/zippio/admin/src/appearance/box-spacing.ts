import type { AppearanceAlignment, BoxSpacing } from './types';

export const BOX_SPACING_SIDES = ['top', 'right', 'bottom', 'left'] as const;

export function boxSpacingToCss(spacing: BoxSpacing): string {
  return `${spacing.top} ${spacing.right} ${spacing.bottom} ${spacing.left}`;
}

export function isBoxSpacingEmpty(spacing?: BoxSpacing): boolean {
  if (!spacing) {
    return true;
  }

  return BOX_SPACING_SIDES.every((side) => (spacing[side] ?? '').trim() === '');
}

/** CSS margin sides that yield the desired horizontal alignment on `.zippio-container`. */
export const MARGIN_FOR_ALIGNMENT: Record<AppearanceAlignment, BoxSpacing> = {
  left: { top: '0', right: 'auto', bottom: '0', left: '0' },
  center: { top: '0', right: 'auto', bottom: '0', left: 'auto' },
  right: { top: '0', right: '0', bottom: '0', left: 'auto' },
};

export function marginForAlignment(alignment: AppearanceAlignment): BoxSpacing {
  return MARGIN_FOR_ALIGNMENT[alignment];
}

export function resolveGeneralMargin(
  margin: BoxSpacing | undefined,
  alignment: AppearanceAlignment,
): BoxSpacing {
  if (!isBoxSpacingEmpty(margin)) {
    return margin as BoxSpacing;
  }

  return marginForAlignment(alignment);
}

export function marginToCssVars(
  margin: BoxSpacing | undefined,
  alignment: AppearanceAlignment,
): Record<string, string> {
  return {
    '--zippio-container-margin': boxSpacingToCss(resolveGeneralMargin(margin, alignment)),
  };
}
