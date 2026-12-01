<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="alert-dialog-header"
    :class="['ui-alert-dialog__header', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-alert-dialog__header {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
  text-align: center;
}

@media (min-width: 40rem) {
  .ui-alert-dialog__header {
    text-align: left;
  }
}
</style>
