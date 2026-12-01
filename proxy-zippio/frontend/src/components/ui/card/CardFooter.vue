<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>()
</script>

<template>
  <div
    data-slot="card-footer"
    :class="['ui-card-footer', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-card-footer {
  display: flex;
  align-items: center;
  padding-left: calc(var(--spacing) * 6);
  padding-right: calc(var(--spacing) * 6);
}

.ui-card-footer.border-t {
  padding-top: calc(var(--spacing) * 6);
}
</style>
