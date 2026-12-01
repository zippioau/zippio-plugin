<script setup lang="ts">
import type { RadioGroupItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  RadioGroupItem,
  useForwardProps,
} from 'reka-ui';

const props = defineProps<RadioGroupItemProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <RadioGroupItem
    data-slot="radio-group-item"
    v-bind="forwardedProps"
    :class="['ui-radio-group-item', props.class]"
  />
</template>

<style scoped>
.ui-radio-group-item {
  aspect-ratio: 1 / 1;
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
  border-radius: 9999px;
  border-width: 1px;
  border-style: solid;
  border-color: var(--input-border);
  color: var(--primary);
  box-shadow: var(--shadow-xs);
  transition-property: color, box-shadow;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  outline: none;
}
.ui-radio-group-item[data-state="checked"] {
  border-width: 0.25rem;
  border-color: var(--primary);
}

.ui-radio-group-item:focus-visible {
  border-color: var(--ring);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--ring) 50%, transparent);
}

.ui-radio-group-item[aria-invalid='true'] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 20%, transparent);
}

.ui-radio-group-item:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}
.ui-radio-group-item:not(:disabled) {
  cursor: pointer;
}
</style>
