<script setup lang="ts">
import type { DropdownMenuSubTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronRight } from '@mdi/js';
import {
  DropdownMenuSubTrigger,
  useForwardProps,
} from 'reka-ui';

const props = defineProps<DropdownMenuSubTriggerProps & { class?: HTMLAttributes['class'], inset?: boolean }>();

const delegatedProps = reactiveOmit(props, 'class', 'inset');
const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <DropdownMenuSubTrigger
    data-slot="dropdown-menu-sub-trigger"
    v-bind="forwardedProps"
    :class="['ui-dropdown-menu-sub-trigger', props.class]"
  >
    <slot />
    <svg-icon type="mdi" :path="mdiChevronRight" class="ui-dropdown-menu-sub-trigger__icon"></svg-icon>
  </DropdownMenuSubTrigger>
</template>

<style>
.ui-dropdown-menu-sub-trigger {
  display: flex;
  align-items: center;
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 2);
  font-size: var(--text-sm);
  border-radius: var(--radius-sm);
  outline: none;
  user-select: none;
  cursor: default;
}

.ui-dropdown-menu-sub-trigger:focus,
.ui-dropdown-menu-sub-trigger[data-state='open'] {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-dropdown-menu-sub-trigger[data-inset] {
  padding-left: calc(var(--spacing) * 8);
}

.ui-dropdown-menu-sub-trigger__icon {
  margin-left: auto;
  width: 1rem;
  height: 1rem;
}
</style>
