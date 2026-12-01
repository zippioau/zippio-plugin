<script setup lang="ts">
import type { DropdownMenuItemProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { DropdownMenuItem, useForwardProps } from 'reka-ui';

const props = withDefaults(defineProps<DropdownMenuItemProps & {
  class?: HTMLAttributes['class'];
  inset?: boolean;
  variant?: 'default' | 'destructive';
}>(), {
  variant: 'default',
});

const delegatedProps = reactiveOmit(props, 'inset', 'variant', 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <DropdownMenuItem
    data-slot="dropdown-menu-item"
    :data-inset="inset ? '' : undefined"
    :data-variant="variant"
    v-bind="forwardedProps"
    :class="['ui-dropdown-menu-item', props.class]"
  >
    <slot />
  </DropdownMenuItem>
</template>

<style>
.ui-dropdown-menu-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: var(--spacing);
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 4);
  border-radius: var(--radius-sm);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  outline: none;
  user-select: none;
  cursor: pointer;
}

.ui-dropdown-menu-item:hover,
.ui-dropdown-menu-item:focus {
  background-color: var(--accent);
}

.ui-dropdown-menu-item[data-disabled] {
  pointer-events: none;
  opacity: 0.5;
}

.ui-dropdown-menu-item[data-inset] {
  padding-left: calc(var(--spacing) * 8);
}

.ui-dropdown-menu-item[data-variant='destructive'] {
  color: var(--destructive-foreground);
}

.ui-dropdown-menu-item[data-variant='destructive']:focus {
  background-color: color-mix(in srgb, var(--destructive) 10%, transparent);
  color: var(--destructive-foreground);
}

.dark .ui-dropdown-menu-item[data-variant='destructive']:focus {
  background-color: color-mix(in srgb, var(--destructive) 40%, transparent);
}

.ui-dropdown-menu-item svg {
  pointer-events: none;
  flex-shrink: 0;
  width: 1rem;
  height: 1rem;
  color: var(--muted-foreground);
}

.ui-dropdown-menu-item[data-variant='destructive'] svg {
  color: var(--destructive-foreground) !important;
}
</style>
