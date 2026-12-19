import { type BookingClockParts, parseBookingNow } from './booking';

export function resolveZippioFormRoot(node: Element | null | undefined): HTMLElement | null {
  if (!node) {
    return null;
  }

  const root = node.closest('.zippio-form');
  return root instanceof HTMLElement ? root : null;
}

export function getZippioFormBookingNow(node: Element | null | undefined): BookingClockParts | null {
  const root = resolveZippioFormRoot(node);
  if (!root) {
    return null;
  }

  return parseBookingNow(root.dataset.bookingNow);
}