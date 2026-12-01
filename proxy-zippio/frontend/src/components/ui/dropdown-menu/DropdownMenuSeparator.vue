<script setup lang="ts">
import type { DropdownMenuSeparatorProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  DropdownMenuSeparator,
} from 'reka-ui';

const props = defineProps<DropdownMenuSeparatorProps & {
  class?: HTMLAttributes['class'];
}>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <DropdownMenuSeparator
    data-slot="dropdown-menu-separator"
    v-bind="delegatedProps"
    :class="['ui-dropdown-menu-separator', props.class]"
  />
</template>

<style>
.ui-dropdown-menu-separator {
  margin: var(--spacing) -var(--spacing);
  height: 1px;
  background-color: var(--border);
}
</style>
