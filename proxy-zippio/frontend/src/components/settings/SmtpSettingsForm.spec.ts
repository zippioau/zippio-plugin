import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import SmtpSettingsForm from './SmtpSettingsForm.vue';
import type { SmtpSettings } from '@/types/smtp-settings.types';

vi.mock('@/lib/translations', () => ({
  default: (key: string) => key,
}));

function buildSettings(overrides: Partial<SmtpSettings> = {}): SmtpSettings {
  return {
    id: 1,
    host: 'smtp.example.com',
    port: 465,
    username: 'smtp-user',
    has_password: true,
    password: 'smtp-password-value',
    from_address: 'noreply@example.com',
    from_name: 'Zippio Proxy',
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

describe('SmtpSettingsForm', () => {
  it('renders mail transport and sender identity sections', () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    expect(wrapper.text()).toContain('Mail transport');
    expect(wrapper.text()).toContain('Sender identity');
    expect(wrapper.text()).toContain('Host');
    expect(wrapper.text()).toContain('Port');
    expect(wrapper.text()).toContain('Username');
    expect(wrapper.text()).toContain('Password');
    expect(wrapper.text()).toContain('From address');
    expect(wrapper.text()).toContain('From name');
  });

  it('loads the stored password into the password field', () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings({ password: 'stored-smtp-password' }) },
    });

    const passwordInput = wrapper.find('input[autocomplete="new-password"]');
    expect((passwordInput.element as HTMLInputElement).value).toBe('stored-smtp-password');
  });

  it('toggles password visibility', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const passwordInput = () => wrapper.find('input[autocomplete="new-password"]');
    expect(passwordInput().attributes('type')).toBe('password');

    await wrapper.find('.ui-input-password-toggle').trigger('click');
    await flushPromises();

    expect(passwordInput().attributes('type')).toBe('text');
  });

  it('omits unchanged fields from the update payload', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: Record<string, unknown>;
    };

    expect(Object.keys(submit.payload)).toHaveLength(0);
  });

  it('omits unchanged password from the update payload', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings({ password: 'stored-smtp-password' }) },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { password?: string };
    };

    expect(submit.payload.password).toBeUndefined();
  });

  it('submits password when a new value is entered', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const passwordInput = wrapper.find('input[autocomplete="new-password"]');
    await passwordInput.setValue('new-smtp-password');

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { password?: string };
    };

    expect(submit.payload.password).toBe('new-smtp-password');
  });

  it('submits host when the value changes', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const hostInput = wrapper.find('input[placeholder="smtp.example.com"]');
    await hostInput.setValue('mail.updated.example');

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { host?: string | null };
    };

    expect(submit.payload.host).toBe('mail.updated.example');
  });

  it('submits from_address when the value changes', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const fromInput = wrapper.find('input[type="email"]');
    await fromInput.setValue('updated@example.com');

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { from_address?: string | null };
    };

    expect(submit.payload.from_address).toBe('updated@example.com');
  });

  it('omits unchanged host from the update payload', async () => {
    const wrapper = mount(SmtpSettingsForm, {
      props: { initialData: buildSettings({ host: 'smtp.example.com' }) },
    });

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: { host?: string | null };
    };

    expect(submit.payload.host).toBeUndefined();
  });
});
