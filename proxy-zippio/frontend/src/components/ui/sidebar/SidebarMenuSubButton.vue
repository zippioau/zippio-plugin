<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import { Primitive } from 'reka-ui';

const props = withDefaults(defineProps<PrimitiveProps & {
  size?: 'sm' | 'md';
  isActive?: boolean;
  class?: HTMLAttributes['class'];
}>(), {
  as: 'a',
  size: 'md',
});

const sizeClass = computed(() => props.size === 'sm' ? 'ui-sidebar-menu-sub-button--sm' : 'ui-sidebar-menu-sub-button--md');
</script>

<template>
  <Primitive
    data-slot="sidebar-menu-sub-button"
    data-sidebar="menu-sub-button"
    :as="as"
    :as-child="asChild"
    :data-size="size"
    :data-active="isActive"
    :class="['ui-sidebar-menu-sub-button', sizeClass, props.class]"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-sidebar-menu-sub-button {
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 1);
  min-height: 1.75rem;
  padding: 0.375rem 1.25rem;
  min-width: 0;
  border-radius: 9999px;
  font-weight: var(--font-weight-normal);
  color: var(--sidebar-foreground);
  outline: none;
  overflow: hidden;
  text-transform: none;
}
.ui-sidebar-menu-sub-button:hover {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-sub-button:active {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-sub-button:focus-visible {
  box-shadow: 0 0 0 2px var(--sidebar-ring);
}
.ui-sidebar-menu-sub-button:disabled,
.ui-sidebar-menu-sub-button[aria-disabled="true"] {
  pointer-events: none;
  opacity: 0.5;
}
.ui-sidebar-menu-sub-button[data-active="true"] {
  background: transparent;
  color: var(--sidebar-accent-foreground);
  font-weight: var(--font-weight-semibold);
}
.ui-sidebar-menu-sub-button[data-active="true"]:hover {
  background: var(--sidebar-accent);
}
.ui-sidebar-menu-sub-button svg {
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-sub-button > span:last-child {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ui-sidebar-menu-sub-button--sm {
  font-size: var(--text-xs);
  line-height: var(--text-xs--line-height);
}
.ui-sidebar-menu-sub-button--md {
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-sub-button {
  display: none;
}
</style>
