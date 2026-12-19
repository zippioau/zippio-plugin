export type FormControl = HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement;

export function asFormControl(el: Element | null): FormControl | null {
  if (
    el instanceof HTMLInputElement ||
    el instanceof HTMLSelectElement ||
    el instanceof HTMLTextAreaElement
  ) {
    return el;
  }

  return null;
}

export function dispatchChange(e: HTMLElement): void {
  if ('createEvent' in document) {
    const n = document.createEvent('HTMLEvents');
    n.initEvent('change', false, true);
    e.dispatchEvent(n);
  } else {
    (e as unknown as { fireEvent: (event: string) => void }).fireEvent('onchange');
  }
}
