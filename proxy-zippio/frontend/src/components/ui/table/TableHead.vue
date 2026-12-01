<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <th
    data-slot="table-head"
    :class="['ui-table-head', props.class]"
  >
    <slot />
  </th>
</template>

<style>
.ui-table-head {
  vertical-align: middle;
  padding: calc(var(--spacing) * 2);
  text-align: left;
  font-weight: var(--font-weight-semibold);
  white-space: nowrap;
}

.ui-table-head > [role="checkbox"] {
  transform: translateY(2px);
}
</style>
