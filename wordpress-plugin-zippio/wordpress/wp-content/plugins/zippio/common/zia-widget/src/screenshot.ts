export type ZiaScreenshotPayload = {
  media_type: 'image/jpeg' | 'image/png' | 'image/webp';
  data: string;
};

export const ZIA_SCREENSHOT_MAX_BYTES = 5_242_880;

const allowedTypes = new Set<ZiaScreenshotPayload['media_type']>([
  'image/jpeg',
  'image/png',
  'image/webp',
]);

export function isAllowedScreenshotType(mime: string): mime is ZiaScreenshotPayload['media_type'] {
  return allowedTypes.has(mime as ZiaScreenshotPayload['media_type']);
}

export async function readScreenshotFile(file: File): Promise<ZiaScreenshotPayload> {
  if (!isAllowedScreenshotType(file.type) || file.size < 1 || file.size > ZIA_SCREENSHOT_MAX_BYTES) {
    throw new Error('invalid');
  }

  const buffer = await file.arrayBuffer();
  const bytes = new Uint8Array(buffer);
  let binary = '';
  for (let i = 0; i < bytes.length; i += 1) {
    binary += String.fromCharCode(bytes[i] ?? 0);
  }

  return {
    media_type: file.type,
    data: btoa(binary),
  };
}