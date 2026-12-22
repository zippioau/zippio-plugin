export const ZIA_SCREENSHOT_MAX_BYTES = 5_242_880;

/** Matches `Zippio_Zia_Chat::validated_screenshot_list_from_upload()` server cap. */
export const ZIA_SCREENSHOT_MAX_COUNT = 10;

const allowedTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);

export function isAllowedScreenshotType(mime: string): boolean {
  return allowedTypes.has(mime);
}

export function assertScreenshotFile(file: File): void {
  if (!isAllowedScreenshotType(file.type) || file.size < 1 || file.size > ZIA_SCREENSHOT_MAX_BYTES) {
    throw new Error('invalid');
  }
}