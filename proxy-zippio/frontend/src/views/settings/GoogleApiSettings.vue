<script setup lang="ts">
import { onMounted, ref } from 'vue';
import GoogleApiSettingsForm from '@/components/settings/GoogleApiSettingsForm.vue';
import { Spinner } from '@/components/ui/spinner';
import googleApiSettingsService from '@/services/google-api-settings.service';
import { useRootStore } from '@/stores/root';
import type { GoogleApiSettings, GoogleApiSettingsFormSubmit } from '@/types/google-api-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const settings = ref<GoogleApiSettings | null>(null);
const isLoading = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref<string | null>(null);

const loadSettings = async () => {
  isLoading.value = true;
  errorMessage.value = null;
  try {
    settings.value = await googleApiSettingsService.get();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load Google API settings');
  } finally {
    isLoading.value = false;
  }
};

onMounted(async () => {
  await loadSettings();
  rootStore.hidePageLoader();
});

const onSubmit = async ({ payload, billingCredentialsFile }: GoogleApiSettingsFormSubmit) => {
  isSubmitting.value = true;
  errorMessage.value = null;
  try {
    if (billingCredentialsFile) {
      await googleApiSettingsService.uploadBillingCredentials(billingCredentialsFile);
    }

    settings.value = await googleApiSettingsService.update(payload);
    rootStore.setNotify({ type: 'success', message: 'Google API settings saved' });
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      billingCredentialsFile
        ? 'Failed to save Google API settings or upload billing credentials'
        : 'Failed to save Google API settings',
    );
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="google-api-settings-page">
    <div class="google-api-settings-page__header">Google API settings</div>
    <div v-if="isLoading" class="google-api-settings-page__loader">
      <Spinner />
    </div>
    <GoogleApiSettingsForm
      v-else
      :initial-data="settings"
      :is-submitting="isSubmitting"
      :error-message="errorMessage"
      @submit="onSubmit"
    />
  </div>
</template>

<style scoped>
.google-api-settings-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.google-api-settings-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.google-api-settings-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}
</style>
