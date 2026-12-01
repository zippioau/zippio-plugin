<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="sidebar-content"
    data-sidebar="content"
    :class="['ui-sidebar-content', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-sidebar-content {
  display: flex;
  min-height: 0;
  flex: 1 1 0%;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
  overflow: auto;
}
.ui-sidebar-container[data-collapsible="icon"] .ui-sidebar-content {
  overflow: hidden;
}
</style>
