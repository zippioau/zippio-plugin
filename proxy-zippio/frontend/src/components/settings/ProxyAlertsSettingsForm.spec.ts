import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import ProxyAlertsSettingsForm from './ProxyAlertsSettingsForm.vue';
import type { ProxyAlertSettings } from '@/types/proxy-alert-settings.types';

vi.mock('@/lib/translations', () => ({
  default: (key: string) => key,
}));

function buildSettings(overrides: Partial<ProxyAlertSettings> = {}): ProxyAlertSettings {
  return {
    id: 1,
    recipients: ['ops-one@example.com', 'ops-two@example.com'],
    throttle_minutes: 60,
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

describe('ProxyAlertsSettingsForm', () => {
  it('does not submit when the primary recipient is missing', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings({ recipients: [] }) },
    });

    await wrapper.find('input[type="email"]').setValue('');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Enter a valid email address');
  });

  it('does not submit when recipients match', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const emailInputs = wrapper.findAll('input[type="email"]');
    await emailInputs[1].setValue('ops-one@example.com');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Each recipient must be unique');
  });

  it('allows a single recipient without a second field', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings({ recipients: ['solo@example.com'] }) },
    });

    expect(wrapper.findAll('input[type="email"]')).toHaveLength(1);

    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as { payload: { recipients: string[] } };
    expect(submit.payload.recipients).toEqual(['solo@example.com']);
  });

  it('does not submit when throttle is zero', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    await wrapper.find('input[type="number"]').setValue(0);
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Throttle must be at least 1 minute');
  });

  it('submits a valid update payload', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const emailInputs = wrapper.findAll('input[type="email"]');
    await emailInputs[0].setValue('alerts-a@example.com');
    await emailInputs[1].setValue('alerts-b@example.com');
    await wrapper.find('input[type="number"]').setValue(120);
    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: {
        recipients: string[];
        throttle_minutes: number;
      };
    };

    expect(submit.payload).toEqual({
      recipients: ['alerts-a@example.com', 'alerts-b@example.com'],
      throttle_minutes: 120,
    });
  });
});