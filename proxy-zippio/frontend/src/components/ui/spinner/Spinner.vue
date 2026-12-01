<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <svg
    xmlns="http://www.w3.org/2000/svg"
    width="24"
    height="24"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    role="status"
    aria-label="Loading"
    :class="['spinner', props.class]"
  >
    <path d="M21 12a9 9 0 1 1-6.219-8.56"></path>
  </svg>
</template>

<style>
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.spinner {
  width: calc(var(--spacing) * 6);
  height: calc(var(--spacing) * 6);
  color: var(--primary);
  animation: spin 1s linear infinite;
}
</style>
