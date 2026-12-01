import { ref } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, type VueWrapper } from '@vue/test-utils';
import ProfileLayout from './ProfileLayout.vue';
import type { MenuItem } from '@/composables/profile/useProfileMenuItems';

const visibleItems = ref<MenuItem[]>([
  { title: 'Personal Details', value: 'main', permissions: ['user.show'], roles: ['admin'] },
  { title: 'Change Password', value: 'security', permissions: ['user.show'], roles: ['admin'] },
]);

vi.mock('@/composables/profile/useProfileMenuItems', () => ({
  useProfileMenuItems: () => ({ visibleItems }),
}));

vi.mock('@/stores/root', () => ({
  useRootStore: () => ({
    initPage: vi.fn(),
    hidePageLoader: vi.fn(),
  }),
}));

function mountProfileLayout(): VueWrapper {
  return mount(ProfileLayout, {
    global: {
      stubs: {
        Card: { template: '<div class="card-stub"><slot /></div>' },
        CardHeader: { template: '<div class="card-header-stub"><slot /></div>' },
        CardContent: { template: '<div class="card-content-stub"><slot /></div>' },
        ProfileMain: { template: '<div data-testid="profile-main">Main content</div>' },
        ProfileSecurity: { template: '<div data-testid="profile-security">Security content</div>' },
      },
    },
  });
}

describe('ProfileLayout', () => {
  beforeEach(() => {
    visibleItems.value = [
      { title: 'Personal Details', value: 'main', permissions: ['user.show'], roles: ['admin'] },
      { title: 'Change Password', value: 'security', permissions: ['user.show'], roles: ['admin'] },
    ];
  });

  it('renders the profile page heading', () => {
    const wrapper = mountProfileLayout();

    expect(wrapper.find('.page-title').text()).toBe('Profile');
  });

  it('renders section tabs when more than one item is visible', () => {
    const wrapper = mountProfileLayout();

    const tabsList = wrapper.find('.card-header-stub [data-slot="tabs-list"]');
    expect(tabsList.exists()).toBe(true);
    expect(tabsList.attributes('aria-label')).toBe('Profile sections');

    const triggers = tabsList.findAll('[data-slot="tabs-trigger"]');
    expect(triggers).toHaveLength(2);
    expect(triggers[0].text()).toBe('Personal Details');
    expect(triggers[1].text()).toBe('Change Password');
    expect(triggers[0].attributes('data-state')).toBe('active');
    expect(triggers[1].attributes('data-state')).toBe('inactive');
  });

  it('hides section tabs when only one menu item is visible', () => {
    visibleItems.value = [{ title: 'Personal Details', value: 'main', permissions: ['user.show'], roles: ['admin'] }];

    const wrapper = mountProfileLayout();

    expect(wrapper.find('[data-slot="tabs-list"]').exists()).toBe(false);
  });

  it('omits the card header when only one menu item is visible', () => {
    visibleItems.value = [{ title: 'Personal Details', value: 'main', permissions: ['user.show'], roles: ['admin'] }];

    const wrapper = mountProfileLayout();

    expect(wrapper.find('.card-header-stub').exists()).toBe(false);
  });

  it('renders the main panel by default', () => {
    const wrapper = mountProfileLayout();

    expect(wrapper.find('[data-testid="profile-main"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="profile-security"]').exists()).toBe(false);
  });

});
