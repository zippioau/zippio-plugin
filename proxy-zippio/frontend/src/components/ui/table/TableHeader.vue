<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <thead
    data-slot="table-header"
    :class="['ui-table-header', props.class]"
  >
    <slot />
  </thead>
</template>

<style>
.ui-table-header > * > * {
  color: var(--table-foreground);
}
</style>
