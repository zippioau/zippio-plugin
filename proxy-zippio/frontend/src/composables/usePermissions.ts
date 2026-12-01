import { computed, type ComputedRef } from 'vue';
import { useAuthStore } from '@/stores/auth';

export interface UsePermissionsReturn {
  permissions: ComputedRef<string[]>;
  roles: ComputedRef<string[]>;
  can: (permission: string) => boolean;
  canAny: (permissionsList: string[]) => boolean;
  canAll: (permissionsList: string[]) => boolean;
  hasRole: (role: string) => boolean;
  hasAnyRole: (rolesList: string[]) => boolean;
}

export function usePermissions(): UsePermissionsReturn {
  const authStore = useAuthStore();

  const permissions = computed((): string[] => authStore.user?.permissions || []);
  const roles = computed((): string[] => authStore.user?.roles || []);

  const can = (permission: string): boolean => {
    return permissions.value.includes(permission);
  };

  const canAny = (permissionsList: string[]): boolean => {
    return permissionsList.some(permission => can(permission));
  };

  const canAll = (permissionsList: string[]): boolean => {
    return permissionsList.every(permission => can(permission));
  };

  const hasRole = (role: string): boolean => {
    return roles.value.includes(role);
  };

  const hasAnyRole = (rolesList: string[]): boolean => {
    return rolesList.some(role => hasRole(role));
  };

  return {
    permissions,
    roles,
    can,
    canAny,
    canAll,
    hasRole,
    hasAnyRole,
  };
}
