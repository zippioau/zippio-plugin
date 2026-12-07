import { beforeEach, describe, expect, it, vi } from 'vitest';

import { createFormPreviewMarkup } from '../appearance/form-preview-markup';
import { initAppearancePreviewWidgets } from '../appearance/preview-widgets';

const initZippioFormWidgetsMock = vi.hoisted(() => vi.fn());

vi.mock('../../../public/src/form-widgets', () => ({
  initZippioFormWidgets: initZippioFormWidgetsMock,
}));

describe('initAppearancePreviewWidgets', () => {
  beforeEach(() => {
    initZippioFormWidgetsMock.mockClear();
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

  it('sets booking clock data and initializes public form widgets on the preview container', () => {
    const previewRoot = document.querySelector('#zippio-appearance-preview')!;

    initAppearancePreviewWidgets(previewRoot);

    const formRoot = previewRoot.querySelector<HTMLElement>('.zippio-form');
    expect(formRoot?.dataset.bookingNow).toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/);
    expect(initZippioFormWidgetsMock).toHaveBeenCalledTimes(1);
    expect(initZippioFormWidgetsMock.mock.calls[0]?.[0]).toBe(
      previewRoot.querySelector('.zippio-container'),
    );
  });
});