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
    data-slot="sheet-overlay"
    :class="['ui-sheet-overlay', props.class]"
    v-bind="delegatedProps"
  >
    <slot />
  </DialogOverlay>
</template>

<style>
.ui-sheet-overlay {
  position: fixed;
  inset: 0;
  background-color: rgba(58, 58, 58, 0.3);
  backdrop-filter: blur(34px);
  animation-duration: 200ms;
  animation-timing-function: ease-in-out;
  animation-fill-mode: forwards;
  z-index: 50;
}
.ui-sheet-overlay[data-state="open"] {
  animation-name: ui-sheet-fade-in;
}
.ui-sheet-overlay[data-state="closed"] {
  animation-name: ui-sheet-fade-out;
}

@keyframes ui-sheet-fade-in {
  from { opacity: 0; }
  to { opacity: 1; }
}
@keyframes ui-sheet-fade-out {
  from { opacity: 1; }
  to { opacity: 0; }
}
</style>
