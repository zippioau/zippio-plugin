<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';
import LoginForm from '@/components/auth/LoginForm.vue';
import type { ApiResponse, AuthLoginPayload } from '@/types';

const errorMessage = ref<string | null>(null);
const isSubmitting = ref(false);

const rootStore = useRootStore();
const authStore = useAuthStore();

rootStore.initPage();

onMounted(() => {
  rootStore.hidePageLoader();
});

const submitLogin = async (payload: AuthLoginPayload) => {
  errorMessage.value = null;
  isSubmitting.value = true;

  try {
    const response: ApiResponse = await authStore.login(payload);

    if (response?.success) {
      location.href = location.origin;
    } else {
      errorMessage.value = response.message || 'Authorization error';
    }
  } catch (error: any) {
    errorMessage.value = error instanceof Error ? error.message : 'Authorization error';
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="login-page">
    <h1 class="login-page__title">Sign in</h1>

    <LoginForm
      :error-message="errorMessage"
      :is-submitting="isSubmitting"
      @submit="submitLogin"
    />
  </div>
</template>

<style scoped>
.login-page {
  display: grid;
  width: 100%;
  max-width: 17rem;
}

.login-page__title {
  margin-bottom: calc(var(--spacing) * 2.5);
  font-size: var(--text-2xl);
  line-height: var(--text-2xl--line-height);
  text-align: center;
}
</style>
