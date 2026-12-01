<script setup lang="ts">
import type { SelectSeparatorProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { SelectSeparator } from 'reka-ui';

const props = defineProps<SelectSeparatorProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <SelectSeparator
    data-slot="select-separator"
    v-bind="delegatedProps"
    :class="['ui-select-separator', props.class]"
  />
</template>

<style>
.ui-select-separator {
  margin: var(--spacing) -var(--spacing);
  height: 1px;
  background-color: var(--border);
  pointer-events: none;
}
</style>
