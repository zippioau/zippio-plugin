<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';
import ResetPasswordForm from '@/components/auth/ResetPasswordForm.vue';
import type { ApiResponse, AuthResetPasswordPayload } from '@/types';

const props = defineProps<{
  token: string;
  email: string;
}>();

const successMessage = ref<string | null>(null);
const errorMessage = ref<string | null>(null);
const isSubmitting = ref(false);

const rootStore = useRootStore();
const authStore = useAuthStore();

rootStore.initPage();

onMounted(() => {
  rootStore.hidePageLoader();
});

const submitResetPassword = async (payload: AuthResetPasswordPayload) => {
  errorMessage.value = null;
  isSubmitting.value = true;

  payload.token = props.token;
  payload.email = props.email;

  try {
    const response: ApiResponse = await authStore.resetPassword(payload);
    if (response?.success) {
      errorMessage.value = null;
      successMessage.value = response.message;
      location.href = location.origin;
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
  <div class="reset-password">
    <h1 class="reset-password__title">Create new password</h1>

    <ResetPasswordForm
      :success-message="successMessage"
      :error-message="errorMessage"
      :is-submitting="isSubmitting"
      @submit="submitResetPassword"
    />
  </div>
</template>

<style scoped>
.reset-password {
  display: flex;
  flex-direction: column;
  width: 100%;
  max-width: 31.5rem;
}

.reset-password__title {
  margin-bottom: calc(var(--spacing) * 10);
  font-size: var(--text-4xl);
  line-height: var(--text-4xl--line-height);
  font-weight: var(--font-weight-bold);
}
</style>
