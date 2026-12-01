<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
  <div
    data-slot="sheet-header"
    :class="['ui-sheet-header', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-sheet-header {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 1.5);
  padding: calc(var(--spacing) * 8);
  border-bottom: 1px solid #e9ecef;
}
.dark .ui-sheet-header {
  border-color: var(--surface-overlay);
}
</style>
