<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <main
    data-slot="sidebar-inset"
    :class="['ui-sidebar-inset', props.class]"
  >
    <slot />
  </main>
</template>

<style>
.ui-sidebar-inset {
  position: relative;
  display: flex;
  width: 100%;
  flex: 1 1 0%;
  flex-direction: column;
}
@media (min-width: 48rem) {
  .ui-sidebar-container[data-variant="inset"] ~ .ui-sidebar-inset {
    margin: calc(var(--spacing) * 2) calc(var(--spacing) * 2) calc(var(--spacing) * 2) 0;
    border-radius: var(--radius-xl);
    box-shadow: var(--shadow-xs);
  }
  .ui-sidebar-container[data-variant="inset"][data-state="collapsed"] ~ .ui-sidebar-inset {
    margin-left: calc(var(--spacing) * 2);
  }
}
</style>
