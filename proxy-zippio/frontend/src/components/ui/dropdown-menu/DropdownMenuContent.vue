<script setup lang="ts">
import type { DropdownMenuContentEmits, DropdownMenuContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  DropdownMenuContent,
  DropdownMenuPortal,
  useForwardPropsEmits,
} from 'reka-ui';

const props = withDefaults(
  defineProps<DropdownMenuContentProps & { class?: HTMLAttributes['class'] }>(),
  {
    sideOffset: 2,
  },
);
const emits = defineEmits<DropdownMenuContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <DropdownMenuPortal>
    <DropdownMenuContent
      data-slot="dropdown-menu-content"
      v-bind="forwarded"
      :class="['ui-dropdown-menu-content', props.class]"
    >
      <slot />
    </DropdownMenuContent>
  </DropdownMenuPortal>
</template>

<style>
@keyframes ui-dropdown-menu-fade-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes ui-dropdown-menu-fade-out {
  from {
    opacity: 1;
  }
  to {
    opacity: 0;
  }
}

@keyframes ui-dropdown-menu-zoom-in {
  from {
    transform: scale(0.95);
  }
  to {
    transform: scale(1);
  }
}

@keyframes ui-dropdown-menu-zoom-out {
  from {
    transform: scale(1);
  }
  to {
    transform: scale(0.95);
  }
}

@keyframes ui-dropdown-menu-slide-in-from-top {
  from {
    transform: translateY(-0.5rem);
  }
  to {
    transform: translateY(0);
  }
}

@keyframes ui-dropdown-menu-slide-in-from-bottom {
  from {
    transform: translateY(0.5rem);
  }
  to {
    transform: translateY(0);
  }
}

@keyframes ui-dropdown-menu-slide-in-from-left {
  from {
    transform: translateX(-0.5rem);
  }
  to {
    transform: translateX(0);
  }
}

@keyframes ui-dropdown-menu-slide-in-from-right {
  from {
    transform: translateX(0.5rem);
  }
  to {
    transform: translateX(0);
  }
}

.ui-dropdown-menu-content {
  min-width: 10rem;
  max-height: var(--reka-dropdown-menu-content-available-height);
  padding-block: var(--spacing);
  border: 1px solid var(--popover-border);
  border-radius: var(--radius-xs);
  background-color: var(--popover);
  color: var(--popover-foreground);
  box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  transform-origin: var(--reka-dropdown-menu-content-transform-origin);
  animation-duration: 0.15s;
  animation-fill-mode: both;
  overflow-x: hidden;
  overflow-y: auto;
  z-index: 50;
}

.ui-dropdown-menu-content[data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in;
  animation-timing-function: ease-out;
}

.ui-dropdown-menu-content[data-state='closed'] {
  animation-name: ui-dropdown-menu-fade-out, ui-dropdown-menu-zoom-out;
  animation-timing-function: ease-in;
}

.ui-dropdown-menu-content[data-side='bottom'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-top;
}

.ui-dropdown-menu-content[data-side='top'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-bottom;
}

.ui-dropdown-menu-content[data-side='left'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-right;
}

.ui-dropdown-menu-content[data-side='right'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-left;
}
</style>
