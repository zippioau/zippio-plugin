import { formatBookingNow } from '../../../public/src/booking';
import { initZippioFormWidgets } from '../../../public/src/form-widgets';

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

  initZippioFormWidgets(container);
}