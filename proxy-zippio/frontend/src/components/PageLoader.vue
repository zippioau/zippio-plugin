<script setup lang="ts">
import { computed } from 'vue';
import { useRootStore } from '@/stores/root';
import { Spinner } from '@/components/ui/spinner';

const rootStore = useRootStore();

const pageLoader = computed(() => rootStore.pageLoader);
</script>

<template>
  <div v-show="pageLoader" class="page-loader">
    <Spinner class="page-loader__spinner" />
  </div>
</template>

<style scoped>
.page-loader {
  position: fixed;
  inset: 0;
  display: grid;
  justify-content: center;
  align-items: center;
  width: 100%;
  height: 100%;
  background-color: var(--surface);
  z-index: 9999;
}

.page-loader__spinner {
  width: 2rem;
  height: 2rem;
}
</style>
