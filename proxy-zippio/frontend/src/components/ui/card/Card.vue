<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div
    data-slot="card"
    :class="['ui-card', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-card {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 6);
  padding-block: calc(var(--spacing) * 4);
  border: 1px solid var(--card-border);
  border-radius: var(--card-radius);
  background-color: var(--card);
  color: var(--card-foreground);
}
</style>
