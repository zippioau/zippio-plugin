import { createFormPreviewMarkup } from './form-preview-markup';
import type { SavedFieldData } from '../form-builder/types';

export function createPreviewMarkup(fields?: SavedFieldData[] | null): string {
  if (fields && fields.length > 0) {
    return createFormPreviewMarkup(fields);
  }

  return `
    <div class="zippio-container zippio-theme-minimal" data-form-id="preview">
      <div class="zippio-form">
        <div class="zippio-fields">
          <div class="zippio-field zippio-field--required">
            <div class="zippio-field__label">Full name</div>
            <div class="zippio-field__input">
              <input class="zippio-input" type="text" placeholder="Jane Doe" />
            </div>
          </div>
          <div class="zippio-field zippio-field--required">
            <div class="zippio-field__label">Email</div>
            <div class="zippio-field__input">
              <input class="zippio-input" type="email" placeholder="jane@example.com" />
            </div>
          </div>
          <div class="zippio-field">
            <div class="zippio-field__label">Service</div>
            <div class="zippio-field__input">
              <select class="js-zippio-select" data-placeholder="Select an option">
                <option value="" disabled selected></option>
                <option value="consultation">Consultation</option>
                <option value="installation">Installation</option>
              </select>
            </div>
          </div>
          <div class="zippio-field">
            <div class="zippio-field__label">Message</div>
            <div class="zippio-field__input">
              <textarea class="zippio-input" rows="4" placeholder="How can we help?"></textarea>
            </div>
          </div>
        </div>
        <div class="zippio-submit-wrapper">
          <button class="zippio-submit" type="button">Send</button>
        </div>
        <div class="zippio-message zippio-message--success zippio-preview-message zippio-preview-message--success">
          Thank you. Your submission was received.
        </div>
        <div class="zippio-message zippio-message--error zippio-preview-message zippio-preview-message--error">
          Please correct the errors below and try again.
        </div>
      </div>
    </div>
  `.trim();
}
