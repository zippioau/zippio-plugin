<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <ul
    data-slot="sidebar-menu"
    data-sidebar="menu"
    :class="['ui-sidebar-menu', props.class]"
  >
    <slot />
  </ul>
</template>

<style>
.ui-sidebar-menu {
  display: flex;
  flex-direction: column;
  width: 100%;
  min-width: 0;
}
</style>
