<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <span
    data-slot="dropdown-menu-shortcut"
    :class="['ui-dropdown-menu-shortcut', props.class]"
  >
    <slot />
  </span>
</template>

<style>
.ui-dropdown-menu-shortcut {
  margin-left: auto;
  font-size: var(--text-xs);
  letter-spacing: 0.1em;
  color: var(--muted-foreground);
}
</style>
