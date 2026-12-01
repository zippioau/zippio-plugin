import { computed, type ComputedRef } from 'vue';
import { usePermissions } from '@/composables/usePermissions';
import { canAccessRouteMeta } from '@/utils/route-access.utils';

export interface MenuItem {
  title: string;
  value: string;
  roles?: string[];
  permissions?: string[];
}

const profileMenuItems: MenuItem[] = [
  {
    title: 'Personal Details',
    value: 'main',
    roles: ['superadmin', 'admin', 'studio'],
    permissions: ['user.show'],
  },
  {
    title: 'Change Password',
    value: 'security',
    roles: ['superadmin', 'admin', 'studio'],
    permissions: ['user.show'],
  },
];

export function useProfileMenuItems(): {
  items: MenuItem[];
  visibleItems: ComputedRef<MenuItem[]>;
} {
  const { roles, permissions } = usePermissions();

  const visibleItems = computed(() => profileMenuItems.filter((item) => {
    return canAccessRouteMeta(
      { roles: item.roles, permissions: item.permissions },
      roles.value,
      permissions.value,
    );
  }));

  return { items: profileMenuItems, visibleItems };
}
