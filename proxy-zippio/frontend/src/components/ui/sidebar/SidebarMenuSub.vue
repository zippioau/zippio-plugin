<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <ul
    data-slot="sidebar-menu-sub"
    data-sidebar="menu-badge"
    :class="['ui-sidebar-menu-sub', props.class]"
  >
    <slot />
  </ul>
</template>

<style>
.ui-sidebar-menu-sub {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.25rem;
  margin: 0;
  padding: 0 0 0.625rem var(--sidebar-sub-indent, 1.5rem);
  list-style: none;
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-menu-sub {
  display: none;
}
</style>
