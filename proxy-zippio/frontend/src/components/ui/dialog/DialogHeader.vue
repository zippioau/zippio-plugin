<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="dialog-header"
    :class="['ui-dialog-header', props.class]"
  >
    <slot />
  </div>
</template>

<style scoped>
.ui-dialog-header {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
  margin-left: calc(var(--spacing) * -8);
  margin-right: calc(var(--spacing) * -8);
  padding-left: calc(var(--spacing) * 8);
  padding-right: calc(var(--spacing) * 16);
  padding-bottom: calc(var(--spacing) * 6);
  border-bottom: 1px solid var(--border);
}
</style>
