<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <tr
    data-slot="table-row"
    :class="['ui-table-row', props.class]"
  >
    <slot />
  </tr>
</template>

<style>
.ui-table-row {
  color: var(--table-foreground);
  transition-property: color, background-color, border-color, text-decoration-color, fill, stroke;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
}
.ui-table-body .ui-table-row:not(:last-child) {
  border-bottom: 1px solid var(--border);
}

.ui-table-body .ui-table-row:hover {
  background-color: var(--muted);
}

.ui-table-body .ui-table-row[data-state="selected"] {
  background-color: var(--muted);
}
</style>
