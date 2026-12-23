import { describe, expect, it, vi, beforeEach } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import ZiaKnowledgePacksPanel from './ZiaKnowledgePacksPanel.vue';
import ziaSettingsService from '@/services/zia-settings.service';
import type { ZiaKnowledgePack } from '@/types/zia-settings.types';

vi.mock('@/services/zia-settings.service', () => ({
  default: {
    updateKnowledgePack: vi.fn(),
    createKnowledgePack: vi.fn(),
  },
}));

function buildPack(overrides: Partial<ZiaKnowledgePack> = {}): ZiaKnowledgePack {
  return {
    id: 1,
    plugin_version: null,
    body: 'Fallback knowledge',
    is_fallback: true,
    updated_at: '2026-01-01T00:00:00+00:00',
    ...overrides,
  };
}

describe('ZiaKnowledgePacksPanel', () => {
  beforeEach(() => {
    vi.mocked(ziaSettingsService.updateKnowledgePack).mockReset();
    vi.mocked(ziaSettingsService.createKnowledgePack).mockReset();
    vi.mocked(ziaSettingsService.updateKnowledgePack).mockResolvedValue(buildPack());
    vi.mocked(ziaSettingsService.createKnowledgePack).mockResolvedValue(
      buildPack({ id: 2, is_fallback: false, plugin_version: '1.0.0', body: '' }),
    );
  });

  it('renders fallback and version pack labels', () => {
    const wrapper = mount(ZiaKnowledgePacksPanel, {
      props: {
        initialPacks: [
          buildPack(),
          buildPack({ id: 2, is_fallback: false, plugin_version: '1.0.8', body: 'Versioned' }),
        ],
      },
    });

    expect(wrapper.text()).toContain('Knowledge packs');
    expect(wrapper.text()).toContain('Fallback pack');
    expect(wrapper.text()).toContain('Version 1.0.8');
    expect(wrapper.text()).toContain('Use as fallback');
    expect(wrapper.text()).toContain('Add version pack');
  });

  it('saves a pack and notifies the parent', async () => {
    const pack = buildPack({ id: 2, is_fallback: false, plugin_version: '1.0.8', body: 'Draft' });
    const wrapper = mount(ZiaKnowledgePacksPanel, {
      props: { initialPacks: [pack] },
    });

    await wrapper.find('textarea').setValue('Updated body');
    await wrapper.findAll('button').find((btn) => btn.text() === 'Save pack')!.trigger('click');
    await flushPromises();

    expect(ziaSettingsService.updateKnowledgePack).toHaveBeenCalledWith(2, {
      body: 'Updated body',
      is_fallback: false,
      plugin_version: '1.0.8',
    });
    expect(wrapper.emitted('packs-updated')).toHaveLength(1);
  });

  it('creates a new versioned pack when Add version pack is clicked', async () => {
    const wrapper = mount(ZiaKnowledgePacksPanel, {
      props: { initialPacks: [buildPack()] },
    });

    await wrapper.findAll('button').find((btn) => btn.text() === 'Add version pack')!.trigger('click');
    await flushPromises();

    expect(ziaSettingsService.createKnowledgePack).toHaveBeenCalledWith({
      plugin_version: '1.0.0',
      body: '',
    });
    expect(wrapper.emitted('packs-updated')).toHaveLength(1);
  });

  it('marks a versioned pack as fallback before saving', async () => {
    const pack = buildPack({ id: 3, is_fallback: false, plugin_version: '1.0.7', body: 'Body' });
    const wrapper = mount(ZiaKnowledgePacksPanel, {
      props: { initialPacks: [pack] },
    });

    await wrapper.findAll('button').find((btn) => btn.text() === 'Use as fallback')!.trigger('click');
    await flushPromises();

    expect(ziaSettingsService.updateKnowledgePack).toHaveBeenCalledWith(3, {
      body: 'Body',
      is_fallback: true,
      plugin_version: null,
    });
    expect(wrapper.emitted('packs-updated')).toHaveLength(1);
  });

  it('shows an error when saving fails', async () => {
    vi.mocked(ziaSettingsService.updateKnowledgePack).mockRejectedValue(new Error('network'));

    const wrapper = mount(ZiaKnowledgePacksPanel, {
      props: {
        initialPacks: [
          buildPack({ id: 2, is_fallback: false, plugin_version: '1.0.8', body: 'Body' }),
        ],
      },
    });

    await wrapper.findAll('button').find((btn) => btn.text() === 'Save pack')!.trigger('click');
    await flushPromises();

    expect(wrapper.text()).toContain('network');
    expect(wrapper.emitted('packs-updated')).toBeUndefined();
  });
});