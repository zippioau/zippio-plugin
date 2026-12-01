<script setup lang="ts">
import PageLoader from '@/components/PageLoader.vue';
import DarkToggle from '@/components/DarkToggle.vue';
</script>

<template>
  <PageLoader />

  <main class="auth-layout">
    <router-view></router-view>
    <DarkToggle class="auth-layout__dark-toggle" />
  </main>
</template>

<style scoped>
.auth-layout {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: calc(var(--spacing) * 6);
  padding: calc(var(--spacing) * 6);
  min-height: 100svh;
}

.auth-layout__dark-toggle {
  position: absolute;
  top: calc(var(--spacing) * 6);
  right: calc(var(--spacing) * 6);
  opacity: 0.5;
  z-index: 10;
}
</style>
