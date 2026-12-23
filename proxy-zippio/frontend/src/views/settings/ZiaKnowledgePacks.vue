<script setup lang="ts">
import { onMounted, ref } from 'vue';
import ZiaKnowledgePacksPanel from '@/components/settings/ZiaKnowledgePacksPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import ziaSettingsService from '@/services/zia-settings.service';
import { useRootStore } from '@/stores/root';
import type { ZiaKnowledgePack } from '@/types/zia-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const packs = ref<ZiaKnowledgePack[]>([]);
const isLoading = ref(true);
const errorMessage = ref<string | null>(null);

const loadPacks = async (options?: { showLoader?: boolean }) => {
  const showLoader = options?.showLoader ?? false;
  if (showLoader) {
    isLoading.value = true;
  }
  errorMessage.value = null;
  try {
    packs.value = await ziaSettingsService.listKnowledgePacks();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load knowledge packs');
  } finally {
    if (showLoader) {
      isLoading.value = false;
    }
  }
};

onMounted(async () => {
  await loadPacks({ showLoader: true });
  rootStore.hidePageLoader();
});
</script>

<template>
  <div class="zia-knowledge-packs-page">
    <div class="zia-knowledge-packs-page__header">Zia knowledge packs</div>
    <p v-if="errorMessage" class="zia-knowledge-packs-page__error">{{ errorMessage }}</p>
    <div v-if="isLoading" class="zia-knowledge-packs-page__loader">
      <Spinner />
    </div>
    <ZiaKnowledgePacksPanel
      v-else
      :initial-packs="packs"
      @packs-updated="loadPacks"
    />
  </div>
</template>

<style scoped>
.zia-knowledge-packs-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-knowledge-packs-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.zia-knowledge-packs-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}

.zia-knowledge-packs-page__error {
  color: var(--destructive);
}
</style>