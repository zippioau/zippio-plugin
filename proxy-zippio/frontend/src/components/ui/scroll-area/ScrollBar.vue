<script setup lang="ts">
import type { ScrollAreaScrollbarProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ScrollAreaScrollbar, ScrollAreaThumb } from 'reka-ui';

const props = withDefaults(defineProps<ScrollAreaScrollbarProps & { class?: HTMLAttributes['class'] }>(), {
  orientation: 'vertical',
});

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <ScrollAreaScrollbar
    data-slot="scroll-area-scrollbar"
    v-bind="delegatedProps"
    :class="props.class"
  >
    <ScrollAreaThumb data-slot="scroll-area-thumb" />
  </ScrollAreaScrollbar>
</template>

<style scoped>
:deep([data-slot="scroll-area-scrollbar"]) {
  display: flex;
  touch-action: none;
  padding: 1px;
  transition-property: color, background-color, border-color, text-decoration-color, fill, stroke;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  user-select: none;
}

:deep([data-slot="scroll-area-scrollbar"][data-orientation="vertical"]) {
  height: 100%;
  width: 0.625rem;
  border-left: 1px solid transparent;
}

:deep([data-slot="scroll-area-scrollbar"][data-orientation="horizontal"]) {
  height: 0.625rem;
  flex-direction: column;
  border-top: 1px solid transparent;
}

:deep([data-slot="scroll-area-thumb"]) {
  background-color: var(--border);
  position: relative;
  flex: 1;
  border-radius: var(--radius-full);
}
</style>
