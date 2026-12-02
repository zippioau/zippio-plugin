<script setup lang="ts">
import { onMounted, ref } from 'vue';
import ProxyAlertsSettingsForm from '@/components/settings/ProxyAlertsSettingsForm.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import proxyAlertSettingsService from '@/services/proxy-alert-settings.service';
import { useRootStore } from '@/stores/root';
import type { ProxyAlertSettings, ProxyAlertSettingsFormSubmit } from '@/types/proxy-alert-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const settings = ref<ProxyAlertSettings | null>(null);
const isLoading = ref(true);
const isSubmitting = ref(false);
const isTesting = ref(false);
const errorMessage = ref<string | null>(null);

const loadSettings = async () => {
  isLoading.value = true;
  errorMessage.value = null;
  try {
    settings.value = await proxyAlertSettingsService.get();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load proxy alert settings');
  } finally {
    isLoading.value = false;
  }
};

onMounted(async () => {
  await loadSettings();
  rootStore.hidePageLoader();
});

const onSubmit = async ({ payload }: ProxyAlertSettingsFormSubmit) => {
  isSubmitting.value = true;
  errorMessage.value = null;
  try {
    settings.value = await proxyAlertSettingsService.update(payload);
    rootStore.setNotify({ type: 'success', message: 'Proxy alert settings saved' });
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to save proxy alert settings');
  } finally {
    isSubmitting.value = false;
  }
};

const onForceTest = async () => {
  isTesting.value = true;
  try {
    const response = await proxyAlertSettingsService.test();
    if (response.sent) {
      rootStore.setNotify({ type: 'success', message: 'Test alert queued to configured recipients' });
      return;
    }

    rootStore.setNotify({ type: 'info', message: 'Test alert was not sent (throttled)' });
  } catch (error) {
    rootStore.setNotify({
      type: 'error',
      message: getApiErrorMessage(error, 'Unable to send test alert'),
    });
  } finally {
    isTesting.value = false;
  }
};
</script>

<template>
  <div class="proxy-alerts-page">
    <div class="proxy-alerts-page__header">Proxy alerts</div>
    <div v-if="isLoading" class="proxy-alerts-page__loader">
      <Spinner />
    </div>
    <template v-else>
      <ProxyAlertsSettingsForm
        :initial-data="settings"
        :is-submitting="isSubmitting"
        :error-message="errorMessage"
        @submit="onSubmit"
      />
      <Button
        type="button"
        variant="secondary-outline"
        class="proxy-alerts-page__test"
        :disabled="isTesting || isSubmitting"
        @click="onForceTest"
      >
        <Spinner v-if="isTesting" class="proxy-alerts-page__test-spinner" />
        <span v-else>Send test alert</span>
      </Button>
    </template>
  </div>
</template>

<style scoped>
.proxy-alerts-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.proxy-alerts-page__header {
  font-size: 1.5rem;
  font-weight: 600;
}

.proxy-alerts-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}

.proxy-alerts-page__test {
  align-self: flex-start;
  width: fit-content;
}

.proxy-alerts-page__test-spinner {
  width: 1rem;
  height: 1rem;
}
</style>