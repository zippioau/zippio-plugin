<script setup lang="ts">
import type { ComboboxItemEmits, ComboboxItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ComboboxItem, useForwardPropsEmits } from 'reka-ui';

const props = defineProps<ComboboxItemProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<ComboboxItemEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <ComboboxItem
    data-slot="combobox-item"
    v-bind="forwarded"
    :class="['ui-combobox-item', props.class]"
  >
    <slot />
  </ComboboxItem>
</template>

<style>
.ui-combobox-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  border-radius: var(--input-radius);
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 2);
  font-size: var(--text-sm);
  outline: none;
  user-select: none;
  cursor: default;
}

.ui-combobox-item[data-highlighted] {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-combobox-item[data-disabled] {
  pointer-events: none;
  opacity: 0.5;
}

.ui-combobox-item svg {
  pointer-events: none;
  flex-shrink: 0;
  width: 1rem;
  height: 1rem;
  color: var(--muted-foreground);
}

.ui-combobox-item svg[class*='text-'] {
  color: inherit;
}

.ui-combobox-item svg[class*='size-'] {
  width: auto;
  height: auto;
}
</style>
