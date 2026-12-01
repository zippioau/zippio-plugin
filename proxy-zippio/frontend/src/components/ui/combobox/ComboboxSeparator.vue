<script setup lang="ts">
import type { ComboboxSeparatorProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ComboboxSeparator } from 'reka-ui';

const props = defineProps<ComboboxSeparatorProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <ComboboxSeparator
    data-slot="combobox-separator"
    v-bind="delegatedProps"
    :class="['ui-combobox-separator', props.class]"
  >
    <slot />
  </ComboboxSeparator>
</template>

<style>
.ui-combobox-separator {
  margin-left: -var(--spacing);
  margin-right: -var(--spacing);
  height: 1px;
  background-color: var(--border);
}
</style>
