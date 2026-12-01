export type RouteAccessMeta = {
  roles?: string[];
  permissions?: string[];
};

export function canAccessRouteMeta(
  meta: RouteAccessMeta,
  userRoles: string[],
  userPermissions: string[],
): boolean {
  if (meta.roles?.length && !meta.roles.some(role => userRoles.includes(role))) {
    return false;
  }

  if (meta.permissions?.length && !meta.permissions.some(permission => userPermissions.includes(permission))) {
    return false;
  }

  return true;
}

export function getRouteMetaForPath(
  routes: Array<{ path: string; meta?: Record<string, unknown> }>,
  path: string,
): RouteAccessMeta {
  const route = routes.find(candidate => candidate.path === path);

  return {
    roles: route?.meta?.roles as string[] | undefined,
    permissions: route?.meta?.permissions as string[] | undefined,
  };
}
