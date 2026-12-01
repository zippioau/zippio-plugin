<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <tbody
    data-slot="table-body"
    :class="['ui-table-body', props.class]"
  >
    <slot />
  </tbody>
</template>

<style>
.ui-table-body > * > * {
  color: var(--table-foreground);
}
</style>
