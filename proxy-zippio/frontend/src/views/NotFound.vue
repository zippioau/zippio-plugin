<script setup lang="ts">
import { onMounted } from 'vue';
import { useRootStore } from '@/stores/root';

const rootStore = useRootStore();
rootStore.initPage();

onMounted(async () => {
  rootStore.hidePageLoader();
});
</script>

<template>
  <div class="page-hero">
    <div class="page-title">Error 404</div>
    <div class="page-sescription">Page not found</div>
  </div>
</template>

<style scoped>
</style>
