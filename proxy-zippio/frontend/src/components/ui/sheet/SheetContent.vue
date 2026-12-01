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
import SheetOverlay from './SheetOverlay.vue';

interface SheetContentProps extends DialogContentProps {
  class?: HTMLAttributes['class'];
  side?: 'top' | 'right' | 'bottom' | 'left';
}

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(defineProps<SheetContentProps>(), {
  side: 'right',
});
const emits = defineEmits<DialogContentEmits>();

const delegatedProps = reactiveOmit(props, 'class', 'side');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <DialogPortal>
    <SheetOverlay />
    <DialogContent
      data-slot="sheet-content"
      :class="[
        'ui-sheet-content',
        `ui-sheet-content--${side}`,
        props.class]"
      v-bind="{ ...forwarded, ...$attrs }"
    >
      <slot />

      <DialogClose
        class="ui-sheet-close"
      >
        <svg-icon type="mdi" :path="mdiClose" class="ui-sheet-close-icon" />
        <span class="ui-sr-only">Close</span>
      </DialogClose>
    </DialogContent>
  </DialogPortal>
</template>

<style>
.ui-sheet-content {
  position: fixed;
  display: flex;
  flex-direction: column;
  background-color: var(--surface-raised);
  color: var(--surface-raised-foreground);
  box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  transition-property: transform;
  transition-timing-function: ease-in-out;
  animation-timing-function: ease-in-out;
  animation-fill-mode: forwards;
  z-index: 50;
}

.ui-sheet-content[data-state="open"] {
  transition-duration: 500ms;
  animation-duration: 500ms;
}

.ui-sheet-content[data-state="closed"] {
  transition-duration: 300ms;
  animation-duration: 300ms;
}

.ui-sheet-content--right {
  top: 0;
  bottom: 0;
  right: 0;
  width: 100%;
  height: 100%;
  border-left: 1px solid var(--border);
}
@media (min-width: 40rem) {
  .ui-sheet-content--right {
    width: 75%;
    max-width: 34.125rem;
  }
}
.ui-sheet-content--right[data-state="open"] {
  animation-name: ui-sheet-slide-in-right;
}
.ui-sheet-content--right[data-state="closed"] {
  animation-name: ui-sheet-slide-out-right;
}

.ui-sheet-content--left {
  top: 0;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 100%;
  border-right: 1px solid var(--border);
}
@media (min-width: 40rem) {
  .ui-sheet-content--left {
    width: 75%;
    max-width: 24rem;
  }
}
.ui-sheet-content--left[data-state="open"] {
  animation-name: ui-sheet-slide-in-left;
}
.ui-sheet-content--left[data-state="closed"] {
  animation-name: ui-sheet-slide-out-left;
}

.ui-sheet-content--top {
  left: 0;
  right: 0;
  top: 0;
  height: auto;
  border-bottom: 1px solid var(--border);
}
.ui-sheet-content--top[data-state="open"] {
  animation-name: ui-sheet-slide-in-top;
}
.ui-sheet-content--top[data-state="closed"] {
  animation-name: ui-sheet-slide-out-top;
}

.ui-sheet-content--bottom {
  left: 0;
  right: 0;
  bottom: 0;
  height: auto;
  border-top: 1px solid var(--border);
}
.ui-sheet-content--bottom[data-state="open"] {
  animation-name: ui-sheet-slide-in-bottom;
}
.ui-sheet-content--bottom[data-state="closed"] {
  animation-name: ui-sheet-slide-out-bottom;
}

@keyframes ui-sheet-slide-in-right {
  from { transform: translateX(100%); }
  to { transform: translateX(0); }
}
@keyframes ui-sheet-slide-out-right {
  from { transform: translateX(0); }
  to { transform: translateX(100%); }
}
@keyframes ui-sheet-slide-in-left {
  from { transform: translateX(-100%); }
  to { transform: translateX(0); }
}
@keyframes ui-sheet-slide-out-left {
  from { transform: translateX(0); }
  to { transform: translateX(-100%); }
}
@keyframes ui-sheet-slide-in-top {
  from { transform: translateY(-100%); }
  to { transform: translateY(0); }
}
@keyframes ui-sheet-slide-out-top {
  from { transform: translateY(0); }
  to { transform: translateY(-100%); }
}
@keyframes ui-sheet-slide-in-bottom {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}
@keyframes ui-sheet-slide-out-bottom {
  from { transform: translateY(0); }
  to { transform: translateY(100%); }
}

.ui-sheet-close {
  position: absolute;
  top: calc(var(--spacing) * 8);
  right: calc(var(--spacing) * 8);
  height: 1.75rem;
  border-radius: var(--radius-xs);
  opacity: 0.7;
  transition-property: opacity;
  transition-duration: 150ms;
  outline: none;
  cursor: pointer;

  @media (min-width: 48rem) {
    height: 2rem;
  }
}
.ui-sheet-close:hover {
  opacity: 1;
}
.ui-sheet-close:focus {
  outline: none;
  box-shadow: 0 0 0 2px var(--surface), 0 0 0 4px var(--ring);
}
.ui-sheet-close[data-state="open"] {
  background-color: var(--secondary);
}
.ui-sheet-close:disabled {
  pointer-events: none;
}

.ui-sheet-close-icon {
  width: 1.25rem;
  height: 1.25rem;
}

.ui-sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border-width: 0;
}
</style>
