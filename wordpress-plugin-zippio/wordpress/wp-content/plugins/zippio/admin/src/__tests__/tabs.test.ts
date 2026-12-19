import { beforeEach, describe, expect, it } from 'vitest';
import { initTabs } from '../tabs';

function createTabsMarkup(): string {
  return `
    <div class="zippio-tabs">
      <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="first">First</button>
      <button type="button" class="js-tab-button zippio-tabs__button" data-tab="second">Second</button>
      <div class="js-tab-content" data-tab="first">First content</div>
      <div class="js-tab-content zippio-hidden" data-tab="second">Second content</div>
    </div>
  `;
}

describe('initTabs', () => {
  beforeEach(() => {
    document.body.innerHTML = createTabsMarkup();
  });

  it('activates the clicked tab and shows matching content', () => {
    initTabs('.zippio-tabs');

    const secondButton = document.querySelector<HTMLButtonElement>('.js-tab-button[data-tab="second"]')!;
    const firstContent = document.querySelector<HTMLElement>('.js-tab-content[data-tab="first"]')!;
    const secondContent = document.querySelector<HTMLElement>('.js-tab-content[data-tab="second"]')!;

    secondButton.click();

    expect(secondButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(document.querySelector('.js-tab-button[data-tab="first"]')?.classList.contains('zippio-tabs__button--active')).toBe(false);
    expect(firstContent.classList.contains('zippio-hidden')).toBe(true);
    expect(secondContent.classList.contains('zippio-hidden')).toBe(false);
  });

  it('scopes tab switching to the selected container', () => {
    document.body.insertAdjacentHTML(
      'beforeend',
      `
        <div class="zippio-tabs" id="other-tabs">
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="first">Other First</button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="second">Other Second</button>
          <div class="js-tab-content" data-tab="first">Other first content</div>
          <div class="js-tab-content zippio-hidden" data-tab="second">Other second content</div>
        </div>
      `
    );

    initTabs('#other-tabs');

    const otherSecondButton = document.querySelector<HTMLButtonElement>('#other-tabs .js-tab-button[data-tab="second"]')!;
    otherSecondButton.click();

    const firstGroupFirstButton = document.querySelector<HTMLButtonElement>('.zippio-tabs:not(#other-tabs) .js-tab-button[data-tab="first"]')!;
    expect(firstGroupFirstButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(document.querySelector('.zippio-tabs:not(#other-tabs) .js-tab-content[data-tab="first"]')?.classList.contains('zippio-hidden')).toBe(false);
  });

  it('ignores button clicks without a data-tab value', () => {
    const container = document.querySelector<HTMLElement>('.zippio-tabs')!;
    const brokenButton = document.createElement('button');
    brokenButton.type = 'button';
    brokenButton.className = 'js-tab-button zippio-tabs__button';
    container.prepend(brokenButton);

    initTabs('.zippio-tabs');
    brokenButton.click();

    const firstButton = document.querySelector<HTMLButtonElement>('.js-tab-button[data-tab="first"]')!;
    const firstContent = document.querySelector<HTMLElement>('.js-tab-content[data-tab="first"]')!;

    expect(firstButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(firstContent.classList.contains('zippio-hidden')).toBe(false);
  });

  it('scopes nested appearance sub-tabs independently from main form editor tabs', () => {
    document.body.innerHTML = `
      <div class="zippio-tabs" id="form-editor-tabs">
        <div class="zippio-tabs__nav">
          <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="form">Form</button>
          <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance">Appearance</button>
        </div>
        <div class="js-tab-content" data-tab="form">Form content</div>
        <div class="js-tab-content zippio-hidden" data-tab="appearance">
          <div class="zippio-tabs zippio-appearance__sub-tabs">
            <div class="zippio-tabs__nav">
              <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="appearance-general">General</button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-buttons">Buttons</button>
            </div>
            <div class="js-tab-content" data-tab="appearance-general">General settings</div>
            <div class="js-tab-content zippio-hidden" data-tab="appearance-buttons">Button settings</div>
          </div>
        </div>
      </div>
    `;

    initTabs('.zippio-tabs');

    const appearanceButton = document.querySelector<HTMLButtonElement>('#form-editor-tabs > .zippio-tabs__nav .js-tab-button[data-tab="appearance"]')!;
    const formContent = document.querySelector<HTMLElement>('#form-editor-tabs > .js-tab-content[data-tab="form"]')!;
    const appearanceContent = document.querySelector<HTMLElement>('#form-editor-tabs > .js-tab-content[data-tab="appearance"]')!;
    const buttonsButton = document.querySelector<HTMLButtonElement>('.zippio-appearance__sub-tabs .js-tab-button[data-tab="appearance-buttons"]')!;
    const generalContent = document.querySelector<HTMLElement>('.zippio-appearance__sub-tabs .js-tab-content[data-tab="appearance-general"]')!;
    const buttonsContent = document.querySelector<HTMLElement>('.zippio-appearance__sub-tabs .js-tab-content[data-tab="appearance-buttons"]')!;

    appearanceButton.click();

    expect(appearanceButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(formContent.classList.contains('zippio-hidden')).toBe(true);
    expect(appearanceContent.classList.contains('zippio-hidden')).toBe(false);

    buttonsButton.click();

    expect(buttonsButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(generalContent.classList.contains('zippio-hidden')).toBe(true);
    expect(buttonsContent.classList.contains('zippio-hidden')).toBe(false);
    expect(appearanceContent.classList.contains('zippio-hidden')).toBe(false);
  });

  it('shows the shortcode tab panel when the shortcode nav button is clicked', () => {
    document.body.innerHTML = `
      <div class="zippio-tabs" id="form-editor-tabs">
        <div class="zippio-tabs__nav">
          <div class="zippio-tabs__list">
            <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="form">Form</button>
            <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance">Appearance</button>
            <button type="button" class="js-tab-button zippio-tabs__button" data-tab="shortcode">Shortcode</button>
          </div>
        </div>
        <div class="js-tab-content" data-tab="form">Form content</div>
        <div class="js-tab-content zippio-hidden" data-tab="appearance">Appearance content</div>
        <div class="js-tab-content zippio-hidden" data-tab="shortcode">
          <div class="zippio-section">
            <code class="zippio-shortcode__code" data-copy-text='[zippio-form id="1"]'>[zippio-form id="1"]</code>
          </div>
        </div>
      </div>
    `;

    initTabs('.zippio-tabs');

    const shortcodeButton = document.querySelector<HTMLButtonElement>(
      '#form-editor-tabs .js-tab-button[data-tab="shortcode"]',
    )!;
    const formButton = document.querySelector<HTMLButtonElement>(
      '#form-editor-tabs .js-tab-button[data-tab="form"]',
    )!;
    const formContent = document.querySelector<HTMLElement>('#form-editor-tabs > .js-tab-content[data-tab="form"]')!;
    const appearanceContent = document.querySelector<HTMLElement>(
      '#form-editor-tabs > .js-tab-content[data-tab="appearance"]',
    )!;
    const shortcodeContent = document.querySelector<HTMLElement>(
      '#form-editor-tabs > .js-tab-content[data-tab="shortcode"]',
    )!;

    shortcodeButton.click();

    expect(shortcodeButton.classList.contains('zippio-tabs__button--active')).toBe(true);
    expect(formButton.classList.contains('zippio-tabs__button--active')).toBe(false);
    expect(formContent.classList.contains('zippio-hidden')).toBe(true);
    expect(appearanceContent.classList.contains('zippio-hidden')).toBe(true);
    expect(shortcodeContent.classList.contains('zippio-hidden')).toBe(false);
    expect(shortcodeContent.querySelector('.zippio-shortcode__code')).not.toBeNull();
  });
});
