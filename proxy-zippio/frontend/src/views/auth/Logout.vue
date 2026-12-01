<script setup lang="ts">
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';

const rootStore = useRootStore();
const authStore = useAuthStore();

rootStore.initPage();

authStore.logout();
</script>

<template>
  <div></div>
</template>
