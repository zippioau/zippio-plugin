<script setup lang="ts">
import type { DropdownMenuSubContentEmits, DropdownMenuSubContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  DropdownMenuSubContent,
  useForwardPropsEmits,
} from 'reka-ui';

const props = defineProps<DropdownMenuSubContentProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<DropdownMenuSubContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <DropdownMenuSubContent
    data-slot="dropdown-menu-sub-content"
    v-bind="forwarded"
    :class="['ui-dropdown-menu__sub-content', props.class]"
  >
    <slot />
  </DropdownMenuSubContent>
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

.ui-dropdown-menu__sub-content {
  min-width: 8rem;
  padding: var(--spacing);
  border-radius: var(--radius-md);
  border: 1px solid var(--border);
  background-color: var(--popover);
  color: var(--popover-foreground);
  box-shadow: var(--shadow-lg);
  transform-origin: var(--reka-dropdown-menu-content-transform-origin);
  animation-duration: 0.15s;
  animation-fill-mode: both;
  overflow: hidden;
  z-index: 50;
}

.ui-dropdown-menu__sub-content[data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in;
  animation-timing-function: ease-out;
}

.ui-dropdown-menu__sub-content[data-state='closed'] {
  animation-name: ui-dropdown-menu-fade-out, ui-dropdown-menu-zoom-out;
  animation-timing-function: ease-in;
}

.ui-dropdown-menu__sub-content[data-side='bottom'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-top;
}

.ui-dropdown-menu__sub-content[data-side='top'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-bottom;
}

.ui-dropdown-menu__sub-content[data-side='left'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-right;
}

.ui-dropdown-menu__sub-content[data-side='right'][data-state='open'] {
  animation-name: ui-dropdown-menu-fade-in, ui-dropdown-menu-zoom-in, ui-dropdown-menu-slide-in-from-left;
}
</style>
