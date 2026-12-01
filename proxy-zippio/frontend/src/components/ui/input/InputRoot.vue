<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <div :class="['ui-input-root', props.class]">
    <slot />
  </div>
</template>

<style>
.ui-input-root {
  position: relative;
  display: inline-flex;
  width: 100%;
}
</style>
