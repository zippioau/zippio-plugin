<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import { Primitive } from 'reka-ui';

const props = withDefaults(defineProps<PrimitiveProps & {
  showOnHover?: boolean;
  class?: HTMLAttributes['class'];
}>(), {
  as: 'button',
});

const showOnHoverClass = computed(() => props.showOnHover ? 'ui-sidebar-menu-action--show-on-hover' : '');
</script>

<template>
  <Primitive
    data-slot="sidebar-menu-action"
    data-sidebar="menu-action"
    :class="['ui-sidebar-menu-action', showOnHoverClass, props.class]"
    :as="as"
    :as-child="asChild"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-sidebar-menu-action {
  position: absolute;
  top: calc(var(--spacing) * 1.5);
  right: calc(var(--spacing) * 1);
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 0;
  width: 1.25rem;
  aspect-ratio: 1 / 1;
  border-radius: var(--radius-md);
  color: var(--sidebar-foreground);
  outline: none;
  transition: transform 150ms ease;
}
.ui-sidebar-menu-action:hover {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu-action:focus-visible {
  box-shadow: 0 0 0 2px var(--sidebar-ring);
}
.ui-sidebar-menu-action svg {
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
}
.ui-sidebar-menu-action::after {
  position: absolute;
  content: '';
  inset: calc(var(--spacing) * -1);
}
@media (min-width: 48rem) {
  .ui-sidebar-menu-action::after {
    display: none;
  }
}
.ui-sidebar-menu__button:hover ~ .ui-sidebar-menu-action {
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu__button[data-size="sm"] ~ .ui-sidebar-menu-action {
  top: var(--spacing);
}
.ui-sidebar-menu__button[data-size="default"] ~ .ui-sidebar-menu-action {
  top: calc(var(--spacing) * 1.5);
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-action {
  display: none;
}

.ui-sidebar-menu-action--show-on-hover {
  opacity: 1;
}
@media (min-width: 48rem) {
  .ui-sidebar-menu-action--show-on-hover {
    opacity: 0;
  }
}
.ui-sidebar-menu__button[data-active="true"] ~ .ui-sidebar-menu-action--show-on-hover {
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-menu__item:focus-within .ui-sidebar-menu-action--show-on-hover,
.ui-sidebar-menu__item:hover .ui-sidebar-menu-action--show-on-hover,
.ui-sidebar-menu-action--show-on-hover[data-state="open"] {
  opacity: 1;
}
</style>
