<script setup lang="ts">
import type { AlertDialogContentEmits, AlertDialogContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  AlertDialogContent,
  AlertDialogOverlay,
  AlertDialogPortal,
  useForwardPropsEmits,
} from 'reka-ui';

const props = defineProps<AlertDialogContentProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<AlertDialogContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits)
</script>

<template>
  <AlertDialogPortal>
    <AlertDialogOverlay
      data-slot="alert-dialog-overlay"
      class="ui-alert-dialog__overlay"
    />
    <AlertDialogContent
      data-slot="alert-dialog-content"
      v-bind="forwarded"
      :class="['ui-alert-dialog__content', props.class]"
    >
      <slot />
    </AlertDialogContent>
  </AlertDialogPortal>
</template>

<style>
.ui-alert-dialog__overlay {
  position: fixed;
  inset: 0;
  background-color: rgb(0 0 0 / 0.8);
  z-index: 50;
}
.ui-alert-dialog__overlay[data-state='open'] {
  animation: ui-alert-dialog-fade-in 0.2s ease-out;
}
.ui-alert-dialog__overlay[data-state='closed'] {
  animation: ui-alert-dialog-fade-out 0.2s ease-in;
}

.ui-alert-dialog__content {
  position: fixed;
  top: 50%;
  left: 50%;
  display: grid;
  gap: calc(var(--spacing) * 4);
  padding: calc(var(--spacing) * 6);
  width: 100%;
  max-width: calc(100% - 2rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background-color: var(--surface);
  box-shadow: var(--shadow-lg);
  transform: translate(-50%, -50%);
  transition-duration: 200ms;
  z-index: 50;
}
@media (min-width: 40rem) {
  .ui-alert-dialog__content {
    max-width: 32rem;
  }
}
.ui-alert-dialog__content[data-state='open'] {
  animation: ui-alert-dialog-fade-in 0.2s ease-out, ui-alert-dialog-zoom-in 0.2s ease-out;
}
.ui-alert-dialog__content[data-state='closed'] {
  animation: ui-alert-dialog-fade-out 0.2s ease-in, ui-alert-dialog-zoom-out 0.2s ease-in;
}

@keyframes ui-alert-dialog-fade-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}
@keyframes ui-alert-dialog-fade-out {
  from {
    opacity: 1;
  }
  to {
    opacity: 0;
  }
}
@keyframes ui-alert-dialog-zoom-in {
  from {
    transform: translate(-50%, -50%) scale(0.95);
  }
  to {
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes ui-alert-dialog-zoom-out {
  from {
    transform: translate(-50%, -50%) scale(1);
  }
  to {
    transform: translate(-50%, -50%) scale(0.95);
  }
}
</style>
