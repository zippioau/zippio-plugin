<script setup lang="ts">
import type { DialogOverlayProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { DialogOverlay } from 'reka-ui';

const props = defineProps<DialogOverlayProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <DialogOverlay
    data-slot="dialog-overlay"
    v-bind="delegatedProps"
    :class="['ui-dialog-overlay', props.class]"
  >
    <slot />
  </DialogOverlay>
</template>

<style>
.ui-dialog-overlay {
  position: fixed;
  inset: 0;
  background-color: rgb(0 0 0 / 0.8);
  z-index: 50;
}

.ui-dialog-overlay[data-state="open"] {
  animation: overlay-in 200ms ease;
}

.ui-dialog-overlay[data-state="closed"] {
  animation: overlay-out 200ms ease;
}

@keyframes overlay-in {
  from {
    opacity: 0;
  }
}

@keyframes overlay-out {
  to {
    opacity: 0;
  }
}
</style>
