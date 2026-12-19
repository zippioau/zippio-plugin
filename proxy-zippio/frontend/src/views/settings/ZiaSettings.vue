<script setup lang="ts">
import { onMounted, ref } from 'vue';
import ZiaSettingsForm from '@/components/settings/ZiaSettingsForm.vue';
import { Spinner } from '@/components/ui/spinner';
import ziaSettingsService from '@/services/zia-settings.service';
import { useRootStore } from '@/stores/root';
import type {
  ZiaChatLog,
  ZiaKnowledgePack,
  ZiaServiceM8Connection,
  ZiaSettings,
  ZiaSettingsFormSubmit,
} from '@/types/zia-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const settings = ref<ZiaSettings | null>(null);
const packs = ref<ZiaKnowledgePack[]>([]);
const serviceM8 = ref<ZiaServiceM8Connection | null>(null);
const chatLogs = ref<ZiaChatLog[]>([]);
const isLoading = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref<string | null>(null);

const loadAll = async () => {
  isLoading.value = true;
  errorMessage.value = null;
  try {
    const [settingsData, packsData, serviceM8Data, chatLogsData] = await Promise.all([
      ziaSettingsService.getSettings(),
      ziaSettingsService.listKnowledgePacks(),
      ziaSettingsService.getServiceM8Connection(),
      ziaSettingsService.listChatLogs(),
    ]);
    settings.value = settingsData;
    packs.value = packsData;
    serviceM8.value = serviceM8Data;
    chatLogs.value = chatLogsData;
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load Zia settings');
  } finally {
    isLoading.value = false;
  }
};

const reloadPacks = async () => {
  packs.value = await ziaSettingsService.listKnowledgePacks();
};

const reloadServiceM8 = async () => {
  serviceM8.value = await ziaSettingsService.getServiceM8Connection();
};

onMounted(async () => {
  await loadAll();
  rootStore.hidePageLoader();
});

const onSubmit = async ({ payload }: ZiaSettingsFormSubmit) => {
  isSubmitting.value = true;
  errorMessage.value = null;
  try {
    settings.value = await ziaSettingsService.updateSettings(payload);
    rootStore.setNotify({ type: 'success', message: 'Zia settings saved' });
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to save Zia settings');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="zia-settings-page">
    <div class="zia-settings-page__header">Zia settings</div>
    <div v-if="isLoading" class="zia-settings-page__loader">
      <Spinner />
    </div>
    <ZiaSettingsForm
      v-else
      :initial-settings="settings"
      :initial-packs="packs"
      :initial-service-m8="serviceM8"
      :initial-chat-logs="chatLogs"
      :is-submitting="isSubmitting"
      :error-message="errorMessage"
      @submit="onSubmit"
      @packs-updated="reloadPacks"
      @servicem8-updated="reloadServiceM8"
    />
  </div>
</template>

<style scoped>
.zia-settings-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-settings-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.zia-settings-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}
</style>