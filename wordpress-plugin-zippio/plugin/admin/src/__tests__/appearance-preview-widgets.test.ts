import flatpickr from 'flatpickr';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { createFormPreviewMarkup } from '../appearance/form-preview-markup';
import { initAppearancePreviewWidgets } from '../appearance/preview-widgets';

const flatpickrMock = vi.mocked(flatpickr);

describe('initAppearancePreviewWidgets', () => {
  beforeEach(() => {
    flatpickrMock.mockClear();
    document.body.innerHTML = `
      <div id="zippio-appearance-preview">
        ${createFormPreviewMarkup([
          {
            type: 'date',
            label: 'Preferred date',
            variable: 'preferred_date',
          },
        ])}
      </div>
    `;
  });

  it('sets booking clock data and initializes flatpickr on preview date fields', () => {
    const previewRoot = document.querySelector('#zippio-appearance-preview')!;

    initAppearancePreviewWidgets(previewRoot);

    const formRoot = previewRoot.querySelector<HTMLElement>('.zippio-form');
    expect(formRoot?.dataset.bookingNow).toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/);
    expect(flatpickrMock).toHaveBeenCalledTimes(1);
  });
});