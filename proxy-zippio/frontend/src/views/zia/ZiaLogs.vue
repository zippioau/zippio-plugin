<script setup lang="ts">
import { onMounted } from 'vue';
import ZiaChatLogsPanel from '@/components/zia/ZiaChatLogsPanel.vue';
import { useRootStore } from '@/stores/root';

const rootStore = useRootStore();

onMounted(() => {
  rootStore.hidePageLoader();
});
</script>

<template>
  <div class="zia-logs-page">
    <div class="zia-logs-page__header">Zia chat logs</div>
    <ZiaChatLogsPanel />
  </div>
</template>

<style scoped>
.zia-logs-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-logs-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}
</style>