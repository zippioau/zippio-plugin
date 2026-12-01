<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div data-slot="table-container" class="ui-table-container">
    <table data-slot="table" :class="['ui-table', props.class]">
      <slot />
    </table>
  </div>
</template>

<style>
.ui-table-container {
  position: relative;
  width: 100%;
  overflow: auto;
}

.ui-table {
  caption-side: bottom;
  width: 100%;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}
</style>
