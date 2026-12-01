<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
  <div
    data-slot="sheet-footer"
    :class="['ui-sheet-footer', props.class]"
  >
    <slot />
  </div>
</template>

<style>
.ui-sheet-footer {
  margin-top: auto;
  padding: calc(var(--spacing) * 6);
}
</style>
