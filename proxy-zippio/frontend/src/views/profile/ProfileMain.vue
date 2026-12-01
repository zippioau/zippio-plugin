<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import ProfileMainForm from '@/components/profile/ProfileMainForm.vue';
import { Spinner } from '@/components/ui/spinner';
import { useUser } from '@/composables/users';
import { useAuthStore } from '@/stores/auth';
import { useRootStore } from '@/stores/root';
import type { ProfilePayload } from '@/types';

const rootStore = useRootStore();

const authStore = useAuthStore();
const router = useRouter();

const { user, isLoading, isSubmitting, errorMessage, fetchUser, updateProfile } = useUser();

const currentUser = computed(() => authStore.user);

onMounted(async () => {
  if (!currentUser.value) {
    rootStore.hidePageLoader();
    return;
  }

  const success = await fetchUser(currentUser.value.id);
  if (!success) {
    router.back();
  }
  rootStore.hidePageLoader();
});

const initialData = computed<Partial<ProfilePayload>>(() => {
  if (!user.value) return {};
  return {
    lastname: user.value.lastname,
    firstname: user.value.firstname,
    email: user.value.email,
  };
});

const onSubmit = async (payload: ProfilePayload) => {
  if (!user.value) return;

  await updateProfile(payload);
};
</script>

<template>
  <div v-if="isLoading" class="profile-main__loader">
    <Spinner />
  </div>

  <ProfileMainForm
    v-else-if="user"
    :is-submitting="isSubmitting"
    :error-message="errorMessage"
    :initial-data="initialData"
    @submit="onSubmit"
  />
</template>

<style scoped>
.profile-main__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}
</style>
