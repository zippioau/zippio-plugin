import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import ZiaSettingsForm from './ZiaSettingsForm.vue';
import type { ZiaSettings } from '@/types/zia-settings.types';
import {
  ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES,
} from '@/types/zia-settings.types';

function buildSettings(overrides: Partial<ZiaSettings> = {}): ZiaSettings {
  return {
    id: 1,
    has_llm_api_key: true,
    llm_api_key: 'stored-key-value',
    llm_api_url: 'https://api.anthropic.com/v1/messages',
    llm_api_format: ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES,
    llm_model_id: 'claude-test',
    website_daily_cap: 20,
    plugin_setup_daily_cap: 30,
    plugin_post_setup_daily_cap: 5,
    support_email: 'support@example.com',
    install_email: 'install@example.com',
    install_checkout_url: 'https://checkout.example.com',
    websites_seo_url: null,
    contact_url: null,
    waitlist_email: 'waitlist@example.com',
    website_quote_recipients: ['quotes@example.com'],
    marketing_cors_origins: ['https://marketing.example.com'],
    price_currency: 'aud',
    price_subscription_monthly: 19,
    price_subscription_yearly: 189,
    price_wordpress_tune_up: 299,
    price_professional_install: 299,
    price_website_quote_from: 1500,
    updated_at: '2026-01-01T00:00:00+00:00',
    ...overrides,
  };
}

async function submitMountedForm(wrapper: VueWrapper): Promise<void> {
  const onSubmit = (wrapper.vm as unknown as {
    $: { setupState: { onSubmit: (event: Event) => Promise<unknown> } };
  }).$.setupState.onSubmit;

  await onSubmit(new Event('submit'));
  await flushPromises();
}

function mountForm(initialSettings: ZiaSettings | null = buildSettings(), extraProps = {}) {
  return mount(ZiaSettingsForm, {
    props: {
      initialSettings,
      initialServiceM8: { connected: false },
      ...extraProps,
    },
  });
}

describe('ZiaSettingsForm', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
  });

  it('renders primary configuration sections', () => {
    const wrapper = mountForm();

    expect(wrapper.text()).toContain('LLM');
    expect(wrapper.text()).toContain('Daily caps');
    expect(wrapper.text()).toContain('Prices');
    expect(wrapper.text()).toContain('Destination emails');
    expect(wrapper.text()).toContain('Zippio ServiceM8');
    expect(wrapper.text()).toContain('Test LLM connection');
    expect(wrapper.text()).toContain('Save settings');
  });

  it('shows ServiceM8 connected status when initial connection is active', () => {
    const wrapper = mountForm(buildSettings(), {
      initialServiceM8: { connected: true, expires_at: '2026-12-31T00:00:00Z' },
    });

    expect(wrapper.text()).toContain('Connected');
    expect(wrapper.text()).toContain('renew automatically');
    expect(wrapper.text()).not.toContain('token expires');
    expect(wrapper.text()).toContain('Disconnect');
  });

  it('shows connect action when ServiceM8 is not connected', () => {
    const wrapper = mountForm(buildSettings(), {
      initialServiceM8: { connected: false },
    });

    expect(wrapper.text()).toContain('Not connected');
    expect(wrapper.text()).toContain('Connect ServiceM8');
  });

  it('renders multiline destination fields from initial settings', () => {
    const wrapper = mountForm(buildSettings({
      website_quote_recipients: ['quote-a@example.com', 'quote-b@example.com'],
      marketing_cors_origins: ['https://a.example.com', 'https://b.example.com'],
    }));

    expect(
      (wrapper.find('textarea[name="website_quote_recipients"]').element as HTMLTextAreaElement).value,
    ).toBe('quote-a@example.com\nquote-b@example.com');
    expect(
      (wrapper.find('textarea[name="marketing_cors_origins"]').element as HTMLTextAreaElement).value,
    ).toBe('https://a.example.com\nhttps://b.example.com');
  });

  it('does not submit when support email is invalid', async () => {
    const wrapper = mountForm();

    const supportInput = wrapper.find('input[name="support_email"]');
    await supportInput.setValue('not-an-email');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Invalid email');
  });

  it('does not submit when a daily cap is below 1', async () => {
    const wrapper = mountForm();

    await wrapper.find('input[name="website_daily_cap"]').setValue(0);
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
  });

  it('does not submit when install checkout URL is not http or https', async () => {
    const wrapper = mountForm();

    await wrapper.find('input[name="install_checkout_url"]').setValue('ftp://checkout.example.com');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('URL must use http or https');
  });

  it('submits a normalized update payload', async () => {
    const wrapper = mountForm(buildSettings({
      install_checkout_url: '',
      websites_seo_url: '',
      price_currency: 'AUD',
    }));

    await wrapper.find('textarea[name="website_quote_recipients"]').setValue(
      'quote-a@example.com\nquote-b@example.com',
    );
    await wrapper.find('textarea[name="marketing_cors_origins"]').setValue(
      'https://a.example.com\nhttps://b.example.com',
    );
    await wrapper.find('input[name="price_currency"]').setValue('usd');
    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: {
        website_quote_recipients: string[];
        marketing_cors_origins: string[];
        install_checkout_url: string | null;
        websites_seo_url: string | null;
        price_currency: string | null;
      };
    };

    expect(submit.payload.website_quote_recipients).toEqual([
      'quote-a@example.com',
      'quote-b@example.com',
    ]);
    expect(submit.payload.marketing_cors_origins).toEqual([
      'https://a.example.com',
      'https://b.example.com',
    ]);
    expect(submit.payload.install_checkout_url).toBeNull();
    expect(submit.payload.websites_seo_url).toBeNull();
    expect(submit.payload.price_currency).toBe('usd');
  });

  it('omits llm_api_key when the field matches the stored value', async () => {
    const wrapper = mountForm(buildSettings({ llm_api_key: 'stored-key-value' }));

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { llm_api_key?: string };
    };
    expect(submit.payload.llm_api_key).toBeUndefined();
  });

  it('includes llm_api_key when the operator enters a new key', async () => {
    const wrapper = mountForm(buildSettings({ llm_api_key: 'stored-key-value' }));

    await wrapper.find('input[name="llm_api_key"]').setValue('fresh-key-value');
    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { llm_api_key?: string };
    };
    expect(submit.payload.llm_api_key).toBe('fresh-key-value');
  });
});