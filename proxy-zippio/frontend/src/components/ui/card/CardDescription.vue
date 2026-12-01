<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div
    data-slot="card-description"
    :class="['ui-card-description', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-card-description {
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}
</style>
