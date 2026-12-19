export function isPhoneInputComplete(input: HTMLInputElement): boolean {
  const mask = (input as HTMLInputElement & { inputmask?: { isComplete: () => boolean } }).inputmask;
  if (mask?.isComplete) {
    return mask.isComplete();
  }

  return input.value.trim() !== '';
}