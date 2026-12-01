<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <tfoot
    data-slot="table-footer"
    :class="['ui-table-footer', props.class]"
  >
    <slot />
  </tfoot>
</template>

<style>
.ui-table-footer {
  border-top: 1px solid var(--border);
  font-weight: var(--font-weight-medium);
  background-color: color-mix(in srgb, var(--muted) 50%, transparent);
}

.ui-table-footer > .ui-table-row:last-child {
  border-bottom-width: 0;
}
</style>
