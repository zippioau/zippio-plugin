<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <li
    data-slot="sidebar-menu-sub-item"
    data-sidebar="menu-sub-item"
    :class="['ui-sidebar-menu-sub-item', props.class]"
  >
    <slot />
  </li>
</template>

<style>
.ui-sidebar-menu-sub-item {
  position: relative;
}
</style>
