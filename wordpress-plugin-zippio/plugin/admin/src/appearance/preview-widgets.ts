import { formatBookingNow } from '../../../public/src/booking';
import { initDatepickers } from '../../../public/src/datepicker';

import { PREVIEW_FORM_SELECTOR } from './preview-styles';

export function initAppearancePreviewWidgets(previewRoot: ParentNode): void {
  const container = previewRoot.querySelector<HTMLElement>(PREVIEW_FORM_SELECTOR);
  if (!container) {
    return;
  }

  const formRoot = container.querySelector<HTMLElement>('.zippio-form');
  if (formRoot) {
    formRoot.dataset.bookingNow = formatBookingNow();
  }

  initDatepickers(container);
}