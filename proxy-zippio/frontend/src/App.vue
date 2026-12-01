<script setup lang="ts">
import 'vue-sonner/style.css';
import '@/assets/styles/main.scss';
import { computed, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { toast } from 'vue-sonner';
import { useRootStore } from '@/stores/root';
import { useAuthStore } from '@/stores/auth';
import AuthLayout from '@/layouts/AuthLayout.vue';
import MainLayout from '@/layouts/MainLayout.vue';
import { Toaster } from '@/components/ui/sonner';
import t from '@/lib/translations';

const rootStore = useRootStore();
const authStore = useAuthStore();
const route = useRoute();

const layout = computed(() => {
  if (route.meta.layout == 'main') {
    return MainLayout;
  } else if (route.meta.layout == 'auth') {
    return AuthLayout;
  }
  return null;
});

watch(() => rootStore.notify, (params) => {
  if (params) {
    const message = t(params.message ?? 'Unknown error occurred');
    if (params.type == 'error') toast.error(message);
    else if (params.type == 'success') toast.success(message);
    else toast(message);
  }
});

onMounted(() => {
  rootStore.loadThemeFromStorage();
  authStore.checkAuth();
})
</script>

<template>
  <Component :is="layout">
    <RouterView />
  </Component>
  <Toaster
    position="bottom-right"
    closeButton
    :toastOptions="{
      classes: {
        toast: 'ui-toast',
        content: 'ui-toast-content',
        title: 'ui-toast-title',
        description: 'ui-toast-description',
        actionButton: 'ui-toast-action',
        cancelButton: 'ui-toast-cancel',
        closeButton: 'ui-toast-close',
        icon: 'ui-toast-icon',
        loader: 'ui-toast--loader',
        error: 'ui-toast--error',
        success: 'ui-toast--success',
        warning: 'ui-toast--warning',
        info: 'ui-toast--info',
      },
    }"
  />
</template>
