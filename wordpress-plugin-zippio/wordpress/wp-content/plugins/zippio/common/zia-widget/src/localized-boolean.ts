/** Values from `wp_localize_script()` may be boolean or string (`"1"` / `"0"`). */
export function parseLocalizedBoolean(value: unknown): boolean {
  return value === true || value === 1 || value === '1';
}