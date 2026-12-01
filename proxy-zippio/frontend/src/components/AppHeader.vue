<script setup lang="ts">
import { ref, computed } from 'vue';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiAccountCircleOutline, mdiLogout, mdiMenu } from '@mdi/js';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuItem,
} from '@/components/ui/dropdown-menu';
import { useAuthStore } from '@/stores/auth';
import { SidebarTrigger } from '@/components/ui/sidebar';
import DarkToggle from '@/components/DarkToggle.vue';
import router from '@/router';

const authStore = useAuthStore();

const currentUser = computed(() => authStore.user);

const avatarPreview = ref<string | null>(currentUser.value.avatar || null);

const getInitials = computed(() => {
  const name = currentUser.value?.lastname || '';
  return name
    .split(' ')
    .map((n: string) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2);
});

const goToProfile = () => {
  router.push({ name: 'profile' }).catch(() => {});
};

const logout = () => {
  router.push({ name: 'logout' }).catch(() => {});
};
</script>

<template>
  <header class="header">
    <div class="header__start">
      <SidebarTrigger class="header__collapse-toggle">
        <SvgIcon type="mdi" :path="mdiMenu" />
      </SidebarTrigger>

      <div class="header-logo">
        <span class="header-logo__text">Zippio Proxy</span>
      </div>
    </div>

    <div class="header__actions">
      <DarkToggle />

      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <button type="button" class="header-user">
            <Avatar class="header-user__avatar">
              <AvatarImage v-if="avatarPreview" :src="avatarPreview" />
              <AvatarFallback v-else>{{ getInitials }}</AvatarFallback>
            </Avatar>
          </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" :side-offset="0">
          <DropdownMenuItem @click.stop="goToProfile">
            <SvgIcon type="mdi" :path="mdiAccountCircleOutline" />
            Profile
          </DropdownMenuItem>
          <DropdownMenuItem @click.stop="logout">
            <SvgIcon type="mdi" :path="mdiLogout" />
            Log Out
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </header>
</template>
