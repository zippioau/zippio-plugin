<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

const props = withDefaults(defineProps<{
  side?: 'left' | 'right';
  class?: HTMLAttributes['class'];
}>(), {
  side: 'right',
});
</script>

<template>
  <div :class="[
    'ui-input-adornment',
    `ui-input-adornment--${props.side}`,
    props.class,
  ]">
    <slot />
  </div>
</template>

<style>
.ui-input-adornment {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  display: inline-flex;
  justify-content: center;
  align-items: center;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  color: #ccc;
  pointer-events: none;
}
.ui-input-adornment--left {
  left: calc(var(--spacing) * 5);
}
.ui-input-adornment--right {
  right: calc(var(--spacing) * 5);
}

.ui-input-adornment > svg {
  width: 1.25rem;
  height: 1.25rem;
}
</style>
