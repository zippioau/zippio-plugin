<script setup lang="ts">
import { onMounted, ref } from 'vue';
import ServiceM8SettingsForm from '@/components/settings/ServiceM8SettingsForm.vue';
import { Spinner } from '@/components/ui/spinner';
import serviceM8SettingsService from '@/services/servicem8-settings.service';
import { useRootStore } from '@/stores/root';
import type { ServiceM8Settings, ServiceM8SettingsFormSubmit } from '@/types/servicem8-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const settings = ref<ServiceM8Settings | null>(null);
const isLoading = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref<string | null>(null);

const loadSettings = async () => {
  isLoading.value = true;
  errorMessage.value = null;
  try {
    settings.value = await serviceM8SettingsService.get();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load ServiceM8 settings');
  } finally {
    isLoading.value = false;
  }
};

onMounted(async () => {
  await loadSettings();
  rootStore.hidePageLoader();
});

const onSubmit = async ({ payload }: ServiceM8SettingsFormSubmit) => {
  isSubmitting.value = true;
  errorMessage.value = null;
  try {
    settings.value = await serviceM8SettingsService.update(payload);
    rootStore.setNotify({ type: 'success', message: 'ServiceM8 settings saved' });
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to save ServiceM8 settings');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="servicem8-settings-page">
    <div class="servicem8-settings-page__header">ServiceM8 settings</div>
    <div v-if="isLoading" class="servicem8-settings-page__loader">
      <Spinner />
    </div>
    <ServiceM8SettingsForm
      v-else
      :initial-data="settings"
      :is-submitting="isSubmitting"
      :error-message="errorMessage"
      @submit="onSubmit"
    />
  </div>
</template>

<style scoped>
.servicem8-settings-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.servicem8-settings-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.servicem8-settings-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}
</style>
