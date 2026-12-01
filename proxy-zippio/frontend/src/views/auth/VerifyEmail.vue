<script setup lang="ts">
import { onMounted } from 'vue';
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';
import type { AuthVerifyEmailPayload } from '@/types';

const props = defineProps<{
  token: string;
  email: string;
}>();

const rootStore = useRootStore();
const authStore = useAuthStore();

rootStore.initPage();

onMounted(() => {
  verifyEmail({ token: props.token, email: props.email } as AuthVerifyEmailPayload);
});

const verifyEmail = async (payload: AuthVerifyEmailPayload) => {
  try {
    await authStore.verifyEmail(payload);
  } catch {
    // Redirect regardless; auth store handles verification errors.
  } finally {
    location.href = location.origin;
  }
};
</script>

<template>
  <div>Verifying email...</div>
</template>
