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
    data-slot="sidebar-group-label"
    data-sidebar="group-label"
    :as="as"
    :as-child="asChild"
    :class="['ui-sidebar-group-label', props.class]"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-sidebar-group-label {
  display: flex;
  height: 2rem;
  flex-shrink: 0;
  align-items: center;
  border-radius: var(--radius-md);
  padding: 0 calc(var(--spacing) * 2);
  color: color-mix(in srgb, var(--sidebar-foreground) 70%, transparent);
  font-size: var(--text-xs);
  line-height: var(--text-xs--line-height);
  font-weight: var(--font-weight-medium);
  outline: none;
  transition: margin 200ms linear, opacity 200ms linear;
}
.ui-sidebar-group-label:focus-visible {
  box-shadow: 0 0 0 2px var(--sidebar-ring);
}
.ui-sidebar-group-label svg {
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-group-label {
  margin-top: calc(var(--spacing) * -8);
  opacity: 0;
}
</style>
