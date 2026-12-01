<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <td
    data-slot="table-cell"
    :class="['ui-table-cell', props.class]"
  >
    <slot />
  </td>
</template>

<style>
.ui-table-cell {
  vertical-align: middle;
  padding: var(--spacing) calc(var(--spacing) * 2);
  white-space: nowrap;
  transition-property: color, background-color, border-color, text-decoration-color, fill, stroke;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
}

.ui-table-cell [role="checkbox"] {
  transform: translateY(0.125rem);
}

.ui-table-row:hover .ui-table-cell {
  background-color: var(--muted);
}

.ui-table-row[data-state="selected"] .ui-table-cell {
  background-color: var(--muted);
}
</style>
