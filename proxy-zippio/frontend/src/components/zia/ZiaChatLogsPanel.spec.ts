import { describe, expect, it, vi, beforeEach } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import ZiaChatLogsPanel from './ZiaChatLogsPanel.vue';
import ziaSettingsService from '@/services/zia-settings.service';
import type { ZiaChatLog } from '@/types/zia-settings.types';

vi.mock('@/services/zia-settings.service', () => ({
  default: {
    listChatLogs: vi.fn(),
  },
}));

function buildLog(overrides: Partial<ZiaChatLog> = {}): ZiaChatLog {
  return {
    id: 1,
    channel: 'plugin',
    plugin_version: '1.0.8',
    transcript: { messages: [{ role: 'user', text: 'Hello' }] },
    created_at: '2026-03-01T10:00:00+00:00',
    ...overrides,
  };
}

describe('ZiaChatLogsPanel', () => {
  beforeEach(() => {
    vi.mocked(ziaSettingsService.listChatLogs).mockReset();
  });

  it('loads chat logs on mount', async () => {
    vi.mocked(ziaSettingsService.listChatLogs).mockResolvedValue({
      success: true,
      data: [buildLog()],
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 1 },
    });

    mount(ZiaChatLogsPanel);
    await flushPromises();

    expect(ziaSettingsService.listChatLogs).toHaveBeenCalledWith({
      page: 1,
      per_page: 10,
    });
  });

  it('shows an empty state when no logs match', async () => {
    vi.mocked(ziaSettingsService.listChatLogs).mockResolvedValue({
      success: true,
      data: [],
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 0 },
    });

    const wrapper = mount(ZiaChatLogsPanel);
    await flushPromises();

    expect(wrapper.text()).toContain('No chat logs match your filters.');
  });

  it('renders log metadata and transcript JSON', async () => {
    vi.mocked(ziaSettingsService.listChatLogs).mockResolvedValue({
      success: true,
      data: [buildLog()],
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 1 },
    });

    const wrapper = mount(ZiaChatLogsPanel);
    await flushPromises();

    expect(wrapper.text()).toContain('plugin');
    expect(wrapper.text()).toContain('v1.0.8');
    expect(wrapper.text()).toContain('"role": "user"');
    expect(wrapper.text()).toContain('Hello');
  });

  it('reloads logs when pagination changes', async () => {
    vi.mocked(ziaSettingsService.listChatLogs).mockResolvedValue({
      success: true,
      data: [],
      pagination: { current_page: 1, last_page: 3, per_page: 10, total: 25 },
    });

    const wrapper = mount(ZiaChatLogsPanel, {
      global: {
        stubs: {
          DatePicker: true,
          Pagination: true,
        },
      },
    });
    await flushPromises();

    const onChatLogsPageChange = (wrapper.vm as unknown as {
      $: { setupState: { onChatLogsPageChange: (page: number) => void } };
    }).$.setupState.onChatLogsPageChange;

    onChatLogsPageChange(2);
    await flushPromises();

    expect(ziaSettingsService.listChatLogs).toHaveBeenLastCalledWith({
      page: 2,
      per_page: 10,
    });
  });

  it('shows API errors from the loader', async () => {
    vi.mocked(ziaSettingsService.listChatLogs).mockRejectedValue(new Error('Forbidden'));

    const wrapper = mount(ZiaChatLogsPanel);
    await flushPromises();

    expect(wrapper.text()).toContain('Forbidden');
  });
});