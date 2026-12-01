<script setup lang="ts">
import type { SelectTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronDown } from '@mdi/js';
import { SelectTrigger, useForwardProps } from 'reka-ui';
import type { SelectTriggerVariants } from '.';

const props = withDefaults(defineProps<SelectTriggerProps & {
  size?: SelectTriggerVariants['size'];
  class?: HTMLAttributes['class'];
}>(), {
  size: 'default',
});

const delegatedProps = reactiveOmit(props, 'class', 'size');
const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <SelectTrigger
    data-slot="select-trigger"
    :data-size="props.size"
    v-bind="forwardedProps"
    :class="['ui-select-trigger', props.class]"
  >
    <slot />
    <SvgIcon type="mdi" :path="mdiChevronDown" class="ui-select-trigger__icon" />
  </SelectTrigger>
</template>

<style>
.ui-select-trigger {
  position: relative;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  width: 100%;
  min-width: 0;
  border: 1px solid var(--input-border);
  border-radius: var(--input-radius);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  white-space: nowrap;
  text-overflow: ellipsis;
  background-color: var(--input);
  transition-property: color, box-shadow;
  transition-duration: 0.1s;
  overflow: hidden;
  outline: none;
  cursor: pointer;
}
.dark .ui-select-trigger {
  background-color: color-mix(in srgb, var(--input) 30%, transparent);
}

.ui-select-trigger[data-placeholder] {
  color: var(--muted-foreground);
}

.ui-select-trigger:disabled {
  pointer-events: none;
  cursor: not-allowed;
  opacity: 0.5;
}

.ui-select-trigger[aria-invalid='true'] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--destructive) 20%, transparent);
}
.dark .ui-select-trigger[aria-invalid="true"] {
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 40%, transparent);
}

.ui-select-trigger__icon {
  position: absolute;
  right: var(--spacing);
  width: 1rem;
  height: 1rem;
  color: var(--muted-foreground);
  transition: transform 0.15s ease-out;
  pointer-events: none;
}
.ui-select-trigger[data-state='open'] .ui-select-trigger__icon {
  --r: 180deg !important;
}

.ui-select-trigger [data-slot='select-value'] {
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  overflow: hidden;
}

/* Sizes */

.ui-select-trigger[data-size="default"] {
  padding-left: calc(var(--spacing) * 2);
  padding-right: calc(var(--spacing) * 6);
  height: calc(var(--input-height));
}
</style>
