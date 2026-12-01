<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="sidebar-menu-badge"
    data-sidebar="menu-badge"
    :class="['ui-sidebar-menu-badge', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-sidebar-menu-badge {
  position: absolute;
  right: var(--spacing);
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 0 var(--spacing);
  min-width: 1.25rem;
  height: 1.25rem;
  border-radius: var(--radius-md);
  font-size: var(--text-xs);
  line-height: var(--text-sm--line-height);
  font-weight: var(--font-weight-medium);
  font-variant-numeric: tabular-nums;
  color: var(--sidebar-foreground);
  pointer-events: none;
  user-select: none;
}
.ui-sidebar-menu__button:hover ~ .ui-sidebar-menu-badge,
.ui-sidebar-menu__button[data-active="true"] ~ .ui-sidebar-menu-badge {
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu__button[data-size="sm"] ~ .ui-sidebar-menu-badge {
  top: var(--spacing);
}
.ui-sidebar-menu__button[data-size="default"] ~ .ui-sidebar-menu-badge {
  top: calc(var(--spacing) * 1.5);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-badge {
  display: none;
}
</style>
