<script setup lang="ts">
import type { PopoverContentEmits, PopoverContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  PopoverContent,
  PopoverPortal,
  useForwardPropsEmits,
} from 'reka-ui';

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(
  defineProps<PopoverContentProps & { class?: HTMLAttributes['class'] }>(),
  {
    align: 'center',
    sideOffset: 4,
  },
);
const emits = defineEmits<PopoverContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <PopoverPortal>
    <PopoverContent
      data-slot="popover-content"
      v-bind="{ ...forwarded, ...$attrs }"
      :class="['ui-popover__content', props.class]"
    >
      <slot />
    </PopoverContent>
  </PopoverPortal>
</template>

<style>
.ui-popover__content {
  padding: calc(var(--spacing) * 4);
  width: 18rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background-color: var(--popover);
  color: var(--popover-foreground);
  box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  transform-origin: var(--reka-popover-content-transform-origin);
  outline: none;
  z-index: 50;
}

.ui-popover__content[data-state="open"] {
  animation-duration: 0.15s;
  animation-timing-function: ease-out;
  animation-fill-mode: both;
  animation-name: ui-popover-fade-in, ui-popover-zoom-in;
}

.ui-popover__content[data-state="closed"] {
  animation-duration: 0.15s;
  animation-timing-function: ease-in;
  animation-fill-mode: both;
  animation-name: ui-popover-fade-out, ui-popover-zoom-out;
}

.ui-popover__content[data-state="open"][data-side="bottom"] {
  animation-name: ui-popover-fade-in, ui-popover-zoom-in, ui-popover-slide-in-from-top;
}

.ui-popover__content[data-state="open"][data-side="left"] {
  animation-name: ui-popover-fade-in, ui-popover-zoom-in, ui-popover-slide-in-from-right;
}

.ui-popover__content[data-state="open"][data-side="right"] {
  animation-name: ui-popover-fade-in, ui-popover-zoom-in, ui-popover-slide-in-from-left;
}

.ui-popover__content[data-state="open"][data-side="top"] {
  animation-name: ui-popover-fade-in, ui-popover-zoom-in, ui-popover-slide-in-from-bottom;
}

@keyframes ui-popover-fade-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes ui-popover-fade-out {
  from {
    opacity: 1;
  }
  to {
    opacity: 0;
  }
}

@keyframes ui-popover-zoom-in {
  from {
    transform: scale(0.95);
  }
  to {
    transform: scale(1);
  }
}

@keyframes ui-popover-zoom-out {
  from {
    transform: scale(1);
  }
  to {
    transform: scale(0.95);
  }
}

@keyframes ui-popover-slide-in-from-top {
  from {
    transform: translateY(-0.5rem);
  }
  to {
    transform: translateY(0);
  }
}

@keyframes ui-popover-slide-in-from-bottom {
  from {
    transform: translateY(0.5rem);
  }
  to {
    transform: translateY(0);
  }
}

@keyframes ui-popover-slide-in-from-left {
  from {
    transform: translateX(-0.5rem);
  }
  to {
    transform: translateX(0);
  }
}

@keyframes ui-popover-slide-in-from-right {
  from {
    transform: translateX(0.5rem);
  }
  to {
    transform: translateX(0);
  }
}
</style>
