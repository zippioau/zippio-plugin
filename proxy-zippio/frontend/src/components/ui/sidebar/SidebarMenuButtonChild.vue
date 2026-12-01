<script setup lang="ts">
import type { AsTag, PrimitiveProps } from 'reka-ui';
import type { Component, HTMLAttributes } from 'vue';
import { Primitive } from 'reka-ui';
import { computed } from 'vue';

export interface SidebarMenuButtonProps extends PrimitiveProps {
  variant?: 'default' | 'outline';
  size?: 'default' | 'sm' | 'lg';
  isActive?: boolean;
  class?: HTMLAttributes['class'];
};

const props = withDefaults(defineProps<SidebarMenuButtonProps>(), {
  variant: 'default',
  size: 'default',
});

const variantClass = computed(() => props.variant === 'outline' ? 'ui-sidebar-menu-button--outline' : '');
const sizeClass = computed(() => {
  if (props.size === 'sm') return 'ui-sidebar-menu-button--sm';
  if (props.size === 'lg') return 'ui-sidebar-menu-button--lg';
  return '';
});
</script>

<template>
  <Primitive
    data-slot="sidebar-menu-button"
    data-sidebar="menu-button"
    :data-size="size"
    :data-active="isActive"
    :as="as ?? 'button'"
    :as-child="asChild"
    v-bind="$attrs"
    :class="['ui-sidebar-menu-button', variantClass, sizeClass, props.class]"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-sidebar-menu-button {
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2.5);
  padding: calc(var(--spacing) * 2) calc(var(--spacing) * 4);
  width: 100%;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  text-align: left;
  transition: width 150ms, height 150ms, padding 150ms;
  outline: none;
  overflow: hidden;
}
.ui-sidebar-menu-button:hover,
.ui-sidebar-menu-button[data-active="true"] {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-button:disabled,
.ui-sidebar-menu-button[aria-disabled="true"] {
  pointer-events: none;
  opacity: 0.5;
}
.ui-sidebar-menu-button[data-state="open"]:hover {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-button > span:last-child {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ui-sidebar-menu-button svg {
  width: 1.25rem;
  height: 1.25rem;
  flex-shrink: 0;
}
.ui-sidebar-menu__item:has([data-sidebar="menu-action"]) .ui-sidebar-menu-button {
  padding-right: calc(var(--spacing) * 8);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-button {
  justify-content: center;
  padding: calc(var(--spacing) * 2);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-button > span {
  display: none;
}

.ui-sidebar-menu-button--outline {
  background: var(--surface);
  box-shadow: 0 0 0 1px var(--sidebar-border);
}
.ui-sidebar-menu-button--outline:hover {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
  box-shadow: 0 0 0 1px var(--sidebar-accent);
}

.ui-sidebar-menu-button--sm {
  height: 1.75rem;
  font-size: var(--text-xs);
}
.ui-sidebar-menu-button--lg {
  height: 3rem;
  font-size: var(--text-sm);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-button--lg {
  padding: 0 !important;
}
</style>
