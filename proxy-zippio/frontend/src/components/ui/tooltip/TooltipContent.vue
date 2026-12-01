<script setup lang="ts">
import type { TooltipContentEmits, TooltipContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TooltipArrow, TooltipContent, TooltipPortal, useForwardPropsEmits } from 'reka-ui';

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(defineProps<TooltipContentProps & { class?: HTMLAttributes['class'] }>(), {
  sideOffset: 4,
});

const emits = defineEmits<TooltipContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');
const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <TooltipPortal>
    <TooltipContent
      data-slot="tooltip-content"
      v-bind="{ ...forwarded, ...$attrs }"
      :class="['ui-tooltip-content', props.class]"
    >
      <slot />

      <TooltipArrow class="ui-tooltip-content__arrow" />
    </TooltipContent>
  </TooltipPortal>
</template>

<style>
.ui-tooltip-content {
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 3);
  width: fit-content;
  border-radius: var(--radius-md);
  font-size: var(--text-xs);
  line-height: var(--text-dm--line-height);
  text-wrap: balance;
  background-color: #ffffff;
  box-shadow: var(--shadow-xl);
  animation: ui-tooltip-content-in 150ms ease-out;
  z-index: 50;
}

.ui-tooltip-content[data-state='closed'] {
  animation: ui-tooltip-content-out 150ms ease-in;
}

.ui-tooltip-content[data-side='bottom'] {
  animation-name: ui-tooltip-content-in-from-top;
}

.ui-tooltip-content[data-side='bottom'][data-state='closed'] {
  animation-name: ui-tooltip-content-out-to-top;
}

.ui-tooltip-content[data-side='top'] {
  animation-name: ui-tooltip-content-in-from-bottom;
}

.ui-tooltip-content[data-side='top'][data-state='closed'] {
  animation-name: ui-tooltip-content-out-to-bottom;
}

.ui-tooltip-content[data-side='left'] {
  animation-name: ui-tooltip-content-in-from-right;
}

.ui-tooltip-content[data-side='left'][data-state='closed'] {
  animation-name: ui-tooltip-content-out-to-right;
}

.ui-tooltip-content[data-side='right'] {
  animation-name: ui-tooltip-content-in-from-left;
}

.ui-tooltip-content[data-side='right'][data-state='closed'] {
  animation-name: ui-tooltip-content-out-to-left;
}

.ui-tooltip-content__arrow {
  width: 0.625rem;
  height: 0.625rem;
  border-radius: var(--radius-xs);
  background-color: #ffffff;
  fill: #ffffff;
  transform: translateY(calc(-50% - 2px)) rotate(45deg);
  z-index: 50;
}

@keyframes ui-tooltip-content-in {
  from {
    opacity: 0;
    transform: scale(0.95);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes ui-tooltip-content-out {
  from {
    opacity: 1;
    transform: scale(1);
  }
  to {
    opacity: 0;
    transform: scale(0.95);
  }
}

@keyframes ui-tooltip-content-in-from-top {
  from {
    opacity: 0;
    transform: translateY(-0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes ui-tooltip-content-out-to-top {
  from {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
  to {
    opacity: 0;
    transform: translateY(-0.5rem) scale(0.95);
  }
}

@keyframes ui-tooltip-content-in-from-bottom {
  from {
    opacity: 0;
    transform: translateY(0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes ui-tooltip-content-out-to-bottom {
  from {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
  to {
    opacity: 0;
    transform: translateY(0.5rem) scale(0.95);
  }
}

@keyframes ui-tooltip-content-in-from-left {
  from {
    opacity: 0;
    transform: translateX(-0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}

@keyframes ui-tooltip-content-out-to-left {
  from {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
  to {
    opacity: 0;
    transform: translateX(-0.5rem) scale(0.95);
  }
}

@keyframes ui-tooltip-content-in-from-right {
  from {
    opacity: 0;
    transform: translateX(0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}

@keyframes ui-tooltip-content-out-to-right {
  from {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
  to {
    opacity: 0;
    transform: translateX(0.5rem) scale(0.95);
  }
}
</style>
