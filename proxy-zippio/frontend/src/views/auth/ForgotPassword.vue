<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';
import ForgotPasswordForm from '@/components/auth/ForgotPasswordForm.vue';
import type { ApiResponse, AuthForgotPasswordPayload } from '@/types';

const successMessage = ref<string | null>(null);
const errorMessage = ref<string | null>(null);
const isSubmitting = ref(false);

const rootStore = useRootStore();
const authStore = useAuthStore();

rootStore.initPage();

onMounted(() => {
  rootStore.hidePageLoader();
});

const submitForgotPassword = async (payload: AuthForgotPasswordPayload) => {
  errorMessage.value = null;
  isSubmitting.value = true;

  try {
    const response: ApiResponse = await authStore.forgotPassword(payload);
    if (response?.success) {
      errorMessage.value = null;
      successMessage.value = response.message;
    } else {
      errorMessage.value = response.message || 'Password reset error';
    }
  } catch (error: any) {
    errorMessage.value = error instanceof Error ? error.message : 'Authorization error';
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="forgot-password">
    <h1 class="forgot-password__title">Reset password</h1>
    <div class="forgot-password__subtitle">Enter your email and we will send you a recovery link.</div>

    <ForgotPasswordForm
      :success-message="successMessage"
      :error-message="errorMessage"
      :is-submitting="isSubmitting"
      @submit="submitForgotPassword"
    />
  </div>
</template>

<style scoped>
.forgot-password {
  display: flex;
  flex-direction: column;
  width: 100%;
  max-width: 31.5rem;
}

.forgot-password__title {
  margin-bottom: calc(var(--spacing) * 2.5);
  font-size: var(--text-4xl);
  line-height: var(--text-4xl--line-height);
  font-weight: var(--font-weight-bold);
}

.forgot-password__subtitle {
  margin-bottom: calc(var(--spacing) * 10);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}
</style>
