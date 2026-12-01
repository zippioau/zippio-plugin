<script setup lang="ts">
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useRootStore } from '@/stores/root';
import { canAccessRouteMeta } from '@/utils/route-access.utils';

const rootStore = useRootStore();
const authStore = useAuthStore();
const router = useRouter();

rootStore.initPage();

onMounted(async () => {
  const canViewDashboard = canAccessRouteMeta(
    {
      roles: ['superadmin', 'admin'],
      permissions: ['google_api_settings.show'],
    },
    authStore.user?.roles ?? [],
    authStore.user?.permissions ?? [],
  );

  if (canViewDashboard) {
    await router.replace({ name: 'dashboard' });
    return;
  }

  rootStore.hidePageLoader();
});
</script>

<template>
  <div />
</template>
