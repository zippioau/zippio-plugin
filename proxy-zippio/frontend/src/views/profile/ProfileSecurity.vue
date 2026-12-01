<script setup lang="ts">
import { onMounted } from 'vue';
import ProfileSecurityForm from '@/components/profile/ProfileSecurityForm.vue';
import { useUser } from '@/composables/users';
import { useRootStore } from '@/stores/root';
import type { UpdatePasswordPayload } from '@/types';

const rootStore = useRootStore();

const { isSubmitting, errorMessage, updatePassword } = useUser();

onMounted(() => {
  rootStore.hidePageLoader();
});

const onSubmit = async (payload: UpdatePasswordPayload) => {
  await updatePassword(payload);
};
</script>

<template>
  <ProfileSecurityForm
    :is-submitting="isSubmitting"
    :error-message="errorMessage"
    @submit="onSubmit"
  />
</template>
