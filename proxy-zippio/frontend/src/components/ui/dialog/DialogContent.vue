<script setup lang="ts">
import type { DialogContentEmits, DialogContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiClose } from '@mdi/js';
import {
  DialogClose,
  DialogContent,
  DialogPortal,
  useForwardPropsEmits,
} from 'reka-ui';
import DialogOverlay from './DialogOverlay.vue';

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(defineProps<DialogContentProps & { class?: HTMLAttributes['class']; showCloseButton?: boolean; scrollable?: boolean }>(), {
  showCloseButton: true,
  scrollable: false,
});
const emits = defineEmits<DialogContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <DialogPortal>
    <DialogOverlay />
    <DialogContent
      data-slot="dialog-content"
      v-bind="{ ...$attrs, ...forwarded }"
      :class="['ui-dialog-content', { 'ui-dialog-content--scrollable': props.scrollable }, props.class]"
    >
      <slot />

      <DialogClose
        v-if="props.showCloseButton"
        data-slot="dialog-close"
        class="ui-dialog-close"
      >
        <SvgIcon type="mdi" :path="mdiClose" />
        <span class="sr-only">Close</span>
      </DialogClose>
    </DialogContent>
  </DialogPortal>
</template>

<style>
.ui-dialog-content {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  padding: calc(var(--spacing) * 6) calc(var(--spacing) * 8);
  width: 100vw;
  height: 100dvh;
  background-color: var(--surface-overlay);
  box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  transition-duration: 200ms;
  z-index: 50;
}
@media (min-width: 48rem) {
  .ui-dialog-content {
    width: fit-content;
    max-width: 100%;
    height: fit-content;
    border-radius: var(--radius-lg);
  }
}

.ui-dialog-content[data-state="open"] {
  animation: content-in 200ms ease;
}
.ui-dialog-content[data-state="closed"] {
  animation: content-out 200ms ease;
}

.ui-dialog-content.ui-dialog-content--scrollable {
  overflow-y: auto;
}
@media (min-width: 48rem) {
  .ui-dialog-content.ui-dialog-content--scrollable {
    max-height: calc(100dvh - 4rem);
  }
}

@keyframes content-in {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.95);
  }
}
@keyframes content-out {
  to {
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.95);
  }
}

.ui-dialog-close {
  --tw-ring-offset-color: var(--surface);
  position: absolute;
  top:calc(var(--spacing) * 4);
  right: calc(var(--spacing) * 4);
  border-radius: var(--radius-xs);
  opacity: 0.7;
  transition-property: opacity;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  cursor: pointer;
}
.ui-dialog-close[data-state="open"] {
  background-color: var(--accent);
  color: var(--muted-foreground);
}
.ui-dialog-close:hover {
  opacity: 1;
}
.ui-dialog-close:focus {
  outline: none;
  box-shadow: 0 0 0 2px var(--ring), 0 0 0 4px var(--surface);
}
.ui-dialog-close:disabled {
  pointer-events: none;
}
.ui-dialog-close svg {
  pointer-events: none;
  flex-shrink: 0;
}
.ui-dialog-close svg:not([class*='size-']) {
  width: 1.25rem;
  height: 1.25rem;
  color: #747474;
}
</style>
