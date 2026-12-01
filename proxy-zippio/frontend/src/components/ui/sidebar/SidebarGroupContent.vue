<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div
    data-slot="sidebar-group-content"
    data-sidebar="group-content"
    :class="['ui-sidebar-group-content', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-sidebar-group-content {
  width: 100%;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}
</style>
