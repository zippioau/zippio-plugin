<script setup lang="ts">
import { onMounted, ref } from 'vue';
import SmtpSettingsForm from '@/components/settings/SmtpSettingsForm.vue';
import { Spinner } from '@/components/ui/spinner';
import smtpSettingsService from '@/services/smtp-settings.service';
import { useRootStore } from '@/stores/root';
import type { SmtpSettings, SmtpSettingsFormSubmit } from '@/types/smtp-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const settings = ref<SmtpSettings | null>(null);
const isLoading = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref<string | null>(null);

const loadSettings = async () => {
  isLoading.value = true;
  errorMessage.value = null;
  try {
    settings.value = await smtpSettingsService.get();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load SMTP settings');
  } finally {
    isLoading.value = false;
  }
};

onMounted(async () => {
  await loadSettings();
  rootStore.hidePageLoader();
});

const onSubmit = async ({ payload }: SmtpSettingsFormSubmit) => {
  isSubmitting.value = true;
  errorMessage.value = null;
  try {
    settings.value = await smtpSettingsService.update(payload);
    rootStore.setNotify({ type: 'success', message: 'SMTP settings saved' });
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to save SMTP settings');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="smtp-settings-page">
    <div class="smtp-settings-page__header">SMTP settings</div>
    <div v-if="isLoading" class="smtp-settings-page__loader">
      <Spinner />
    </div>
    <SmtpSettingsForm
      v-else
      :initial-data="settings"
      :is-submitting="isSubmitting"
      :error-message="errorMessage"
      @submit="onSubmit"
    />
  </div>
</template>

<style scoped>
.smtp-settings-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.smtp-settings-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.smtp-settings-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}
</style>
