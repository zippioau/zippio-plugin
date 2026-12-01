export function createPreviewMarkup(): string {
  return `
    <div class="cc-container cc-theme-minimal" data-form-id="preview">
      <div class="cc-form">
        <div class="cc-fields">
          <div class="cc-field cc-field--required">
            <div class="cc-field__label">Full name</div>
            <div class="cc-field__input">
              <input class="cc-input" type="text" placeholder="Jane Doe" />
            </div>
          </div>
          <div class="cc-field cc-field--required">
            <div class="cc-field__label">Email</div>
            <div class="cc-field__input">
              <input class="cc-input" type="email" placeholder="jane@example.com" />
            </div>
          </div>
          <div class="cc-field">
            <div class="cc-field__label">Service</div>
            <div class="cc-field__input">
              <select class="cc-input">
                <option value="" disabled selected>Select an option</option>
                <option value="consultation">Consultation</option>
                <option value="installation">Installation</option>
              </select>
            </div>
          </div>
          <div class="cc-field">
            <div class="cc-field__label">Message</div>
            <div class="cc-field__input">
              <textarea class="cc-input" rows="4" placeholder="How can we help?"></textarea>
            </div>
          </div>
        </div>
        <div class="cc-submit-wrapper">
          <button class="cc-submit" type="button">Send</button>
        </div>
        <div class="cc-message cc-message--success cc-preview-message cc-preview-message--success">
          Thank you. Your submission was received.
        </div>
        <div class="cc-message cc-message--error cc-preview-message cc-preview-message--error">
          Please correct the errors below and try again.
        </div>
      </div>
    </div>
  `.trim();
}
