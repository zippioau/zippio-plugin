<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

interface SkeletonProps {
  class?: HTMLAttributes['class'];
};

const props = defineProps<SkeletonProps>();
</script>

<template>
  <div
    data-slot="skeleton"
    class="ui-skeleton"
    :class="props.class"
  />
</template>

<style>
.ui-skeleton {
  border-radius: var(--radius-md);;
  background-color: hsl(var(--primary) / 0.1);
  animation: ui-skeleton-pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes ui-skeleton-pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}
</style>
