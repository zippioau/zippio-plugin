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
    recipient_one: 'ops-one@example.com',
    recipient_two: 'ops-two@example.com',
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
  it('does not submit when recipient one is missing', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings({ recipient_one: null }) },
    });

    await wrapper.find('input[placeholder="ops-one@example.com"]').setValue('');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Enter a valid email for recipient one');
  });

  it('does not submit when recipients match', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    await wrapper.find('input[placeholder="ops-two@example.com"]').setValue('ops-one@example.com');
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Recipient two must differ from recipient one');
  });

  it('does not submit when throttle is zero', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    const throttleInput = wrapper.find('input[type="number"]');
    await throttleInput.setValue(0);
    await submitMountedForm(wrapper);

    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.text()).toContain('Throttle must be at least 1 minute');
  });

  it('submits a valid update payload', async () => {
    const wrapper = mount(ProxyAlertsSettingsForm, {
      props: { initialData: buildSettings() },
    });

    await wrapper.find('input[placeholder="ops-one@example.com"]').setValue('alerts-a@example.com');
    await wrapper.find('input[placeholder="ops-two@example.com"]').setValue('alerts-b@example.com');
    await wrapper.find('input[type="number"]').setValue(120);
    await submitMountedForm(wrapper);

    const submit = wrapper.emitted('submit')?.[0]?.[0] as {
      payload: {
        recipient_one: string;
        recipient_two: string;
        throttle_minutes: number;
      };
    };

    expect(submit.payload).toEqual({
      recipient_one: 'alerts-a@example.com',
      recipient_two: 'alerts-b@example.com',
      throttle_minutes: 120,
    });
  });
});