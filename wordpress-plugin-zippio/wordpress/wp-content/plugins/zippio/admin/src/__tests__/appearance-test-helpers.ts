import type { BoxSpacing } from '../appearance/types';

export function renderBoxSpacingInputs(path: string, spacing: BoxSpacing): string {
  const sides = ['top', 'right', 'bottom', 'left'] as const;

  return sides
    .map(
      (side) =>
        `<input type="text" class="js-appearance-control" data-appearance-field="${path}.${side}" value="${spacing[side]}" />`,
    )
    .join('\n');
}

export const EMPTY_BOX_SPACING: BoxSpacing = { top: '', right: '', bottom: '', left: '' };
