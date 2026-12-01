<script setup lang="ts">
import type { DropdownMenuCheckboxItemEmits, DropdownMenuCheckboxItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiCheck } from '@mdi/js';
import {
  DropdownMenuCheckboxItem,
  DropdownMenuItemIndicator,
  useForwardPropsEmits,
} from 'reka-ui';

const props = defineProps<DropdownMenuCheckboxItemProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<DropdownMenuCheckboxItemEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <DropdownMenuCheckboxItem
    data-slot="dropdown-menu-checkbox-item"
    v-bind="forwarded"
    :class="['ui-dropdown-menu-checkbox-item', props.class]"
  >
    <DropdownMenuItemIndicator as-child class="ui-dropdown-menu-checkbox-item__indicator">
      <svg-icon type="mdi" :path="mdiCheck"></svg-icon>
    </DropdownMenuItemIndicator>
    <slot />
  </DropdownMenuCheckboxItem>
</template>

<style>
.ui-dropdown-menu-checkbox-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 2) calc(var(--spacing) * 1.5) calc(var(--spacing) * 8);
  border-radius: var(--radius-sm);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  outline: none;
  user-select: none;
  cursor: default;
}

.ui-dropdown-menu-checkbox-item:focus {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-dropdown-menu-checkbox-item[data-disabled] {
  pointer-events: none;
  opacity: 0.5;
}

.ui-dropdown-menu-checkbox-item__indicator {
  position: absolute;
  left: calc(var(--spacing) * 2);
  display: flex;
  align-items: center;
  justify-content: center;
  width: 0.875rem;
  height: 0.875rem;
  flex-shrink: 0;
  fill: currentColor;
  pointer-events: none;
}
</style>
