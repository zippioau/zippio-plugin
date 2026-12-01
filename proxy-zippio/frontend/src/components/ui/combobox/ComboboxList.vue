<script setup lang="ts">
import type { ComboboxContentEmits, ComboboxContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ComboboxContent, ComboboxPortal, useForwardPropsEmits } from 'reka-ui';

const props = withDefaults(defineProps<ComboboxContentProps & { class?: HTMLAttributes['class'] }>(), {
  position: 'popper',
  align: 'center',
  sideOffset: 4,
});
const emits = defineEmits<ComboboxContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');
const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <ComboboxPortal>
    <ComboboxContent
      data-slot="combobox-list"
      v-bind="forwarded"
      :class="['ui-combobox-list', props.class]"
    >
      <slot />
    </ComboboxContent>
  </ComboboxPortal>
</template>

<style>
.ui-combobox-list {
  width: 12.5rem;
  min-width: var(--reka-combobox-trigger-width);
  border-radius: var(--input-radius);
  border: 1px solid var(--border);
  background-color: var(--popover);
  color: var(--popover-foreground);
  transform-origin: var(--reka-combobox-content-transform-origin);
  overflow: hidden;
  box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  outline: none;
  z-index: 50;
}

.ui-combobox-list[data-state='open'][data-side='bottom'] {
  animation: ui-combobox-list-in-bottom 150ms ease-out;
}

.ui-combobox-list[data-state='open'][data-side='top'] {
  animation: ui-combobox-list-in-top 150ms ease-out;
}

.ui-combobox-list[data-state='open'][data-side='left'] {
  animation: ui-combobox-list-in-left 150ms ease-out;
}

.ui-combobox-list[data-state='open'][data-side='right'] {
  animation: ui-combobox-list-in-right 150ms ease-out;
}

.ui-combobox-list[data-state='closed'] {
  animation: ui-combobox-list-out 150ms ease-in;
}

@keyframes ui-combobox-list-in-bottom {
  from {
    opacity: 0;
    transform: translateY(-0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes ui-combobox-list-in-top {
  from {
    opacity: 0;
    transform: translateY(0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes ui-combobox-list-in-left {
  from {
    opacity: 0;
    transform: translateX(0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}

@keyframes ui-combobox-list-in-right {
  from {
    opacity: 0;
    transform: translateX(-0.5rem) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}

@keyframes ui-combobox-list-out {
  from {
    opacity: 1;
    transform: scale(1);
  }
  to {
    opacity: 0;
    transform: scale(0.95);
  }
}
</style>
