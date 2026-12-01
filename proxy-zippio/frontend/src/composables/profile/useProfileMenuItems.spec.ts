import { computed, ref } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const rolesRef = ref<string[]>([]);
const permissionsRef = ref<string[]>([]);

vi.mock('@/composables/usePermissions', () => ({
  usePermissions: () => ({
    roles: computed(() => rolesRef.value),
    permissions: computed(() => permissionsRef.value),
    can: (permission: string) => permissionsRef.value.includes(permission),
    canAny: (permissionsList: string[]) => permissionsList.some(p => permissionsRef.value.includes(p)),
    canAll: (permissionsList: string[]) => permissionsList.every(p => permissionsRef.value.includes(p)),
    hasRole: (role: string) => rolesRef.value.includes(role),
    hasAnyRole: (rolesList: string[]) => rolesList.some(role => rolesRef.value.includes(role)),
  }),
}));

import { useProfileMenuItems } from './useProfileMenuItems';

describe('useProfileMenuItems', () => {
  beforeEach(() => {
    rolesRef.value = [];
    permissionsRef.value = [];
  });

  it('exposes the full static profile menu definition', () => {
    const { items } = useProfileMenuItems();

    expect(items).toHaveLength(2);
    expect(items.map(item => item.value)).toEqual(['main', 'security']);
    expect(items.map(item => item.title)).toEqual(['Personal Details', 'Change Password']);
  });

  it('includes all items when the user role and permissions match', () => {
    rolesRef.value = ['admin'];
    permissionsRef.value = ['user.show'];

    const { visibleItems } = useProfileMenuItems();

    expect(visibleItems.value).toHaveLength(2);
    expect(visibleItems.value.map(item => item.value)).toEqual(['main', 'security']);
  });

  it('filters items when the user lacks a required menu role', () => {
    rolesRef.value = ['operator'];
    permissionsRef.value = ['user.show'];

    const { visibleItems } = useProfileMenuItems();

    expect(visibleItems.value).toHaveLength(0);
  });

  it('filters items when item permissions are missing on the user', () => {
    rolesRef.value = ['studio'];
    permissionsRef.value = [];

    const { visibleItems } = useProfileMenuItems();

    expect(visibleItems.value).toHaveLength(0);
  });

  it('reacts when roles or permissions change', () => {
    rolesRef.value = ['admin'];
    permissionsRef.value = [];

    const { visibleItems } = useProfileMenuItems();
    expect(visibleItems.value).toHaveLength(0);

    permissionsRef.value = ['user.show'];
    expect(visibleItems.value).toHaveLength(2);
  });
});
