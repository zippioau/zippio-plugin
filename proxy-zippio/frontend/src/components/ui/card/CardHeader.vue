<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div
    data-slot="card-header"
    :class="['ui-card-header', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-card-header {
  display: grid;
  gap: calc(var(--spacing) * 1.5);
  padding-inline: calc(var(--spacing) * 4);
}

.ui-card-header:has([data-slot="card-action"]) {
  grid-template-columns: 1fr auto;
}
</style>
