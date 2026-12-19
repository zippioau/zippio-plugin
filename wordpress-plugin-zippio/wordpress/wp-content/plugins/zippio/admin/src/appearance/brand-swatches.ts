/**
 * Fixed brand swatches shown on the Appearance tab (spec order).
 */
export const BRAND_SWATCHES = [
  '#12355B',
  '#1F4D3A',
  '#E07A2F',
  '#C0392B',
  '#3A3A3A',
  '#3A8FBF',
  '#0F6E6E',
  '#C5922C',
] as const;

export type BrandSwatch = (typeof BRAND_SWATCHES)[number];