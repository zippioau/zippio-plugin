<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { Primitive } from 'reka-ui';

const props = defineProps<PrimitiveProps & {
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <Primitive
    data-slot="sidebar-group-action"
    data-sidebar="group-action"
    :as="as"
    :as-child="asChild"
    :class="['ui-sidebar-group-action', props.class]"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-sidebar-group-action {
  position: absolute;
  top: calc(var(--spacing) * 3.5);
  right: calc(var(--spacing) * 3);
  display: flex;
  aspect-ratio: 1 / 1;
  width: 1.25rem;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-md);
  padding: 0;
  color: var(--sidebar-foreground);
  outline: none;
  transition: transform 150ms ease;
}
.ui-sidebar-group-action:hover {
  background: var(--sidebar-accent);
  color: var(--sidebar-accent-foreground);
}
.ui-sidebar-group-action:focus-visible {
  box-shadow: 0 0 0 2px var(--sidebar-ring);
}
.ui-sidebar-group-action svg {
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
}
.ui-sidebar-group-action::after {
  position: absolute;
  content: '';
  inset: calc(var(--spacing) * -1);
}
@media (min-width: 48rem) {
  .ui-sidebar-group-action::after {
    display: none;
  }
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-group-action {
  display: none;
}
</style>
