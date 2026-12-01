<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div
    data-slot="card-content"
    :class="['ui-card-content', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-card-content {
  padding-inline: calc(var(--spacing) * 4);
  flex: 1;
}
</style>
