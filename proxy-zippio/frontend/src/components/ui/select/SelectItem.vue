<script setup lang="ts">
import type { SelectItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiCheck } from '@mdi/js';
import {
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  useForwardProps,
} from 'reka-ui';

const props = defineProps<SelectItemProps & {
  class?: HTMLAttributes['class'];
}>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <SelectItem
    data-slot="select-item"
    v-bind="forwardedProps"
    :class="['ui-select-item', props.class]"
  >
    <SelectItemText class="ui-select-item__text">
      <slot />
    </SelectItemText>

    <SelectItemIndicator as-child class="ui-select-item__indicator">
      <SvgIcon type="mdi" :path="mdiCheck" />
    </SelectItemIndicator>
  </SelectItem>
</template>

<style>
.ui-select-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  padding-left: calc(var(--spacing) * 2);
  padding-right: calc(var(--spacing) * 6);
  padding-block: var(--spacing);
  width: 100%;
  border-radius: var(--input-radius);
  font-size: var(--text-sm);
  line-height: var(--line-height-sm);
  white-space: nowrap;
  outline: none;
  user-select: none;
  cursor: pointer;
}
.ui-select-item:focus {
  background-color: var(--accent);
  color: var(--accent-foreground);
}
.ui-select-item[data-disabled] {
  pointer-events: none;
  opacity: 0.5;
}

.ui-select-item__indicator {
  position: absolute;
  right: var(--spacing);
  display: flex;
  justify-content: center;
  align-items: center;
  flex-shrink: 0;
  width: 1rem;
  height: 1rem;
  pointer-events: none;
  color: var(--muted-foreground);
}

.ui-select-item__text {
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
}
</style>
