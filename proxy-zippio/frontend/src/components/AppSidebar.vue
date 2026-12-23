<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiBellOutline, mdiBookOutline, mdiEmailOutline, mdiGoogleMaps, mdiLinkVariant, mdiRobotOutline, mdiTextBoxOutline, mdiViewDashboard } from '@mdi/js';
import {
  Sidebar,
  SidebarContent,
  SidebarGroup,
  SidebarGroupContent,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarSeparator,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import router from '@/router';
import { canAccessRouteMeta, getRouteMetaForPath } from '@/utils/route-access.utils';

const { roles, permissions, hasAnyRole } = usePermissions();
const route = useRoute();

type SidebarItem = {
  title: string;
  url: string;
  icon: string;
  roles: string[];
};

const mainItems: SidebarItem[] = [
  {
    title: 'Dashboard',
    url: '/dashboard',
    icon: mdiViewDashboard,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'Google API',
    url: '/settings/google-api',
    icon: mdiGoogleMaps,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'ServiceM8',
    url: '/settings/servicem8',
    icon: mdiLinkVariant,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'SMTP',
    url: '/settings/smtp',
    icon: mdiEmailOutline,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'Proxy alerts',
    url: '/settings/proxy-alerts',
    icon: mdiBellOutline,
    roles: ['superadmin', 'admin'],
  },
];

const ziaItems: SidebarItem[] = [
  {
    title: 'Zia settings',
    url: '/settings/zia',
    icon: mdiRobotOutline,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'Zia packs',
    url: '/settings/zia-knowledge-packs',
    icon: mdiBookOutline,
    roles: ['superadmin', 'admin'],
  },
  {
    title: 'Zia logs',
    url: '/logs/zia',
    icon: mdiTextBoxOutline,
    roles: ['superadmin', 'admin'],
  },
];

const isNavItemVisible = (item: SidebarItem): boolean => {
  if (item.roles && !hasAnyRole(item.roles)) {
    return false;
  }

  const routeMeta = getRouteMetaForPath(router.getRoutes(), item.url);

  return canAccessRouteMeta(routeMeta, roles.value, permissions.value);
};

const visibleMainItems = computed(() => mainItems.filter(isNavItemVisible));
const visibleZiaItems = computed(() => ziaItems.filter(isNavItemVisible));

const isActive = (item: { url: string }) => {
  return route.path === item.url || route.path.startsWith(item.url + '/');
};
</script>

<template>
  <Sidebar collapsible="icon" class="sidebar">
    <SidebarContent>
      <SidebarGroup v-if="visibleMainItems.length > 0">
        <SidebarGroupContent>
          <SidebarMenu>
            <SidebarMenuItem
              v-for="item in visibleMainItems"
              :key="item.title"
            >
              <SidebarMenuButton asChild :isActive="isActive(item)">
                <RouterLink :to="item.url">
                  <SvgIcon type="mdi" :path="item.icon" />
                  <span>{{ item.title }}</span>
                </RouterLink>
              </SidebarMenuButton>
            </SidebarMenuItem>
          </SidebarMenu>
        </SidebarGroupContent>
      </SidebarGroup>
      <SidebarSeparator v-if="visibleMainItems.length > 0 && visibleZiaItems.length > 0" />
      <SidebarGroup v-if="visibleZiaItems.length > 0">
        <SidebarGroupContent>
          <SidebarMenu>
            <SidebarMenuItem
              v-for="item in visibleZiaItems"
              :key="item.title"
            >
              <SidebarMenuButton asChild :isActive="isActive(item)">
                <RouterLink :to="item.url">
                  <SvgIcon type="mdi" :path="item.icon" />
                  <span>{{ item.title }}</span>
                </RouterLink>
              </SidebarMenuButton>
            </SidebarMenuItem>
          </SidebarMenu>
        </SidebarGroupContent>
      </SidebarGroup>
    </SidebarContent>
  </Sidebar>
</template>

<style scoped>
.sidebar-nav-collapsible {
  width: 100%;
}

.sidebar-nav-collapsible__chevron {
  margin-left: auto;
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
  opacity: 0.75;
  transition: transform 0.1s ease-in-out;
}

.sidebar-nav-collapsible__chevron--open {
  transform: rotate(180deg);
}
</style>
