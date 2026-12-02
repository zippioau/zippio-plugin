import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import GoogleApiSettingsForm from './GoogleApiSettingsForm.vue';
import type { GoogleApiSettings } from '@/types/google-api-settings.types';

vi.mock('@/lib/translations', () => ({
  default: (key: string) => key,
}));

function buildSettings(overrides: Partial<GoogleApiSettings> = {}): GoogleApiSettings {
  return {
    id: 1,
    has_google_api_key: true,
    google_api_key: 'stored-google-key',
    places_enabled: true,
    has_billing_credentials: false,
    billing_account_name: null,
    min_balance_threshold: null,
    balance_notification_email: null,
    balance_notifications_enabled: false,
    last_known_balance: null,
    last_balance_checked_at: null,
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

describe('GoogleApiSettingsForm', () => {
  it('renders the Enable Google Places toggle label', () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: { initialData: buildSettings() },
    });

    expect(wrapper.text()).toContain('Enable Google Places');
  });

  it('renders balance notification card labels', () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: { initialData: buildSettings() },
    });

    expect(wrapper.text()).toContain('Balance notifications');
    expect(wrapper.text()).toContain('Enable balance email notifications');
    expect(wrapper.text()).toContain('Minimum balance threshold (USD)');
    expect(wrapper.text()).toContain('Notification email');
  });

  it('shows billing credential hints when configured', () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: {
        initialData: buildSettings({
          has_billing_credentials: true,
          billing_account_name: 'billingAccounts/012345-678901-ABCDEF',
        }),
      },
    });

    expect(wrapper.text()).toContain('Billing credentials are configured.');
    expect(wrapper.text()).toContain('Billing account: billingAccounts/012345-678901-ABCDEF');
  });

  it('shows last checked balance summary when balance data exists', () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: {
        initialData: buildSettings({
          last_known_balance: 42.5,
          last_balance_checked_at: '2026-03-01T12:00:00+00:00',
        }),
      },
    });

    expect(wrapper.text()).toContain('Last checked balance: $42.50');
    expect(wrapper.text()).toContain('01.03.2026');
  });

  it('submits places_enabled in the update payload', async () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: {
        initialData: buildSettings({ places_enabled: false }),
      },
    });

    await submitMountedForm(wrapper);

    const submitEvents = wrapper.emitted('submit');
    expect(submitEvents).toBeTruthy();

    const submit = submitEvents?.[0]?.[0] as {
      payload: { places_enabled?: boolean };
      billingCredentialsFile: File | null;
    };
    expect(submit.payload.places_enabled).toBe(false);
    expect(submit.billingCredentialsFile).toBeNull();
  });

  it('submits balance notification fields in the update payload', async () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: {
        initialData: buildSettings({
          min_balance_threshold: 25.5,
          balance_notification_email: 'alerts@example.com',
          balance_notifications_enabled: true,
        }),
      },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: {
        min_balance_threshold?: number | null;
        balance_notification_email?: string | null;
        balance_notifications_enabled?: boolean;
      };
      billingCredentialsFile: File | null;
    };

    expect(submit.payload.balance_notifications_enabled).toBe(true);
    expect(submit.payload.min_balance_threshold).toBe(25.5);
    expect(submit.payload.balance_notification_email).toBe('alerts@example.com');
    expect(submit.billingCredentialsFile).toBeNull();
  });

  it('normalizes empty balance fields to null in the update payload', async () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: {
        initialData: buildSettings({
          min_balance_threshold: null,
          balance_notification_email: null,
          balance_notifications_enabled: false,
        }),
      },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: {
        min_balance_threshold?: number | null;
        balance_notification_email?: string | null;
      };
    };

    expect(submit.payload.min_balance_threshold).toBeNull();
    expect(submit.payload.balance_notification_email).toBeNull();
  });

  it('shows selected file name and defers upload until save', async () => {
    const wrapper = mount(GoogleApiSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const file = new File(['{"type":"service_account"}'], 'credentials.json', {
      type: 'application/json',
    });
    const input = wrapper.find('input[type="file"]');
    Object.defineProperty(input.element, 'files', {
      configurable: true,
      value: [file],
    });

    await input.trigger('change');
    await flushPromises();

    expect(wrapper.text()).toContain('credentials.json');
    expect(wrapper.text()).toContain('Selected file will be uploaded when you save settings.');
    expect(wrapper.emitted('submit')).toBeUndefined();

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      billingCredentialsFile: File | null;
    };

    expect(submit.billingCredentialsFile?.name).toBe('credentials.json');
  });
});
