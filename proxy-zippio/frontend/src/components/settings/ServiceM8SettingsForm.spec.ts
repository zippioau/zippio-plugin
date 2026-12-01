import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import ServiceM8SettingsForm from './ServiceM8SettingsForm.vue';
import type { ServiceM8Settings } from '@/types/servicem8-settings.types';

vi.mock('@/lib/translations', () => ({
  default: (key: string) => key,
}));

function buildSettings(overrides: Partial<ServiceM8Settings> = {}): ServiceM8Settings {
  return {
    id: 1,
    client_id: 'servicem8-app-id',
    has_client_secret: true,
    client_secret: 'servicem8-client-secret-value',
    redirect_uri: 'https://crm.example.com/api/external/servicem8/oauth/callback',
    oauth_enabled: false,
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

describe('ServiceM8SettingsForm', () => {
  it('renders the Enable ServiceM8 OAuth toggle label', () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: { initialData: buildSettings() },
    });

    expect(wrapper.text()).toContain('Enable ServiceM8 OAuth');
  });

  it('renders OAuth credential labels and redirect URI', () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: { initialData: buildSettings() },
    });

    expect(wrapper.text()).toContain('OAuth credentials');
    expect(wrapper.text()).toContain('Client ID');
    expect(wrapper.text()).toContain('Client secret');
    expect(wrapper.text()).toContain('Redirect URI');
    const redirectInput = wrapper.find('input[readonly]');
    expect((redirectInput.element as HTMLInputElement).value).toBe(
      'https://crm.example.com/api/external/servicem8/oauth/callback',
    );
  });

  it('loads the stored client secret into the field', () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: {
        initialData: buildSettings({ client_secret: 'servicem8-client-secret-value' }),
      },
    });

    const secretInput = wrapper.find('input[autocomplete="new-password"]');
    expect((secretInput.element as HTMLInputElement).value).toBe('servicem8-client-secret-value');
  });

  it('toggles client secret visibility', async () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: { initialData: buildSettings() },
    });

    const secretInput = () => wrapper.find('input[autocomplete="new-password"]');
    expect(secretInput().attributes('type')).toBe('password');

    await wrapper.find('.ui-input-password-toggle').trigger('click');
    await flushPromises();

    expect(secretInput().attributes('type')).toBe('text');
  });

  it('submits oauth_enabled in the update payload', async () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: {
        initialData: buildSettings({ oauth_enabled: true }),
      },
    });

    await submitMountedForm(wrapper);

    const submitEvents = wrapper.emitted('submit');
    expect(submitEvents).toBeTruthy();

    const submit = submitEvents?.[0]?.[0] as {
      payload: { oauth_enabled?: boolean; client_secret?: string };
    };
    expect(submit.payload.oauth_enabled).toBe(true);
    expect(submit.payload.client_secret).toBeUndefined();
  });

  it('omits unchanged client_secret from the update payload', async () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: {
        initialData: buildSettings({ has_client_secret: true }),
      },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { client_secret?: string; oauth_enabled?: boolean };
    };

    expect(submit.payload.oauth_enabled).toBe(false);
    expect(submit.payload.client_secret).toBeUndefined();
  });

  it('submits client_secret when a new value is entered', async () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: { initialData: buildSettings() },
    });

    const secretInput = wrapper.find('input[autocomplete="new-password"]');
    await secretInput.setValue('new-client-secret');

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { client_secret?: string };
    };

    expect(submit.payload.client_secret).toBe('new-client-secret');
  });

  it('omits unchanged client_id from the update payload', async () => {
    const wrapper = mount(ServiceM8SettingsForm, {
      props: {
        initialData: buildSettings({ client_id: 'servicem8-app-id' }),
      },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { client_id?: string | null };
    };

    expect(submit.payload.client_id).toBeUndefined();
  });
});
