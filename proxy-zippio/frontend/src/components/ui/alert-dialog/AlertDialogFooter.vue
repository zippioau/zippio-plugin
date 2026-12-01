<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="alert-dialog-footer"
    :class="['ui-alert-dialog__footer', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-alert-dialog__footer {
  display: flex;
  flex-direction: column-reverse;
  gap: calc(var(--spacing) * 2);
}

@media (min-width: 40rem) {
  .ui-alert-dialog__footer {
    flex-direction: row;
    justify-content: flex-end;
  }
}
</style>
