import { beforeEach, describe, expect, it } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import router from '@/router';
import { useAuthStore } from '@/stores/auth';
import type { AuthUser } from '@/types';

function createAuthUser(overrides: Partial<AuthUser> = {}): AuthUser {
  return {
    id: 1,
    login: 'test',
    email: 'test@example.com',
    lastname: 'Test',
    firstname: 'User',
    avatar: null,
    roles: ['admin'],
    permissions: ['user.show'],
    accessToken: 'token',
    ...overrides,
  };
}

describe('profile routes', () => {
  beforeEach(async () => {
    setActivePinia(createPinia());
    localStorage.clear();
    sessionStorage.clear();
    await router.replace('/');
  });

  it('registers a single profile route at /profile', () => {
    const profileRoute = router.getRoutes().find(route => route.name === 'profile');

    expect(profileRoute).toBeDefined();
    expect(profileRoute?.path).toBe('/profile');
    expect(profileRoute?.children ?? []).toHaveLength(0);
    expect(profileRoute?.meta?.permissions).toEqual(['user.show']);
  });

  it('loads the profile page for an authorized user', async () => {
    useAuthStore().user = createAuthUser();

    await router.push('/profile');
    await router.isReady();

    expect(router.currentRoute.value.name).toBe('profile');
    expect(router.currentRoute.value.path).toBe('/profile');
  });

  it('redirects legacy profile paths to /profile', async () => {
    useAuthStore().user = createAuthUser();

    await router.push('/profile/main');
    await router.isReady();
    expect(router.currentRoute.value.path).toBe('/profile');

    await router.push('/profile/security');
    await router.isReady();
    expect(router.currentRoute.value.path).toBe('/profile');
  });

  it('sends unauthenticated users to login', async () => {
    await router.push('/profile');

    expect(router.currentRoute.value.path).toBe('/auth/login');
  });

  it('denies profile access when user.show permission is missing', async () => {
    useAuthStore().user = createAuthUser({ permissions: [] });

    await router.push('/profile');

    expect(router.currentRoute.value.name).toBe('notfound');
  });
});
