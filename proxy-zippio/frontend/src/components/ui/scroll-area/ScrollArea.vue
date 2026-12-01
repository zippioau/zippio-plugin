<script setup lang="ts">
import type { ScrollAreaRootProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  ScrollAreaCorner,
  ScrollAreaRoot,
  ScrollAreaViewport,
} from 'reka-ui';
import ScrollBar from './ScrollBar.vue';

const props = defineProps<ScrollAreaRootProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <ScrollAreaRoot
    data-slot="scroll-area"
    v-bind="delegatedProps"
    :class="props.class"
  >
    <ScrollAreaViewport data-slot="scroll-area-viewport">
      <slot />
    </ScrollAreaViewport>
    <ScrollBar />
    <ScrollAreaCorner />
  </ScrollAreaRoot>
</template>

<style scoped>
:deep([data-slot="scroll-area"]) {
  position: relative;
}

:deep([data-slot="scroll-area-viewport"]) {
  width: 100%;
  height: 100%;
  border-radius: inherit;
  transition-property: color, box-shadow;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  outline: none;
}

:deep([data-slot="scroll-area-viewport"]:focus-visible) {
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--ring) 50%, transparent);
  outline-width: 1px;
}
</style>
