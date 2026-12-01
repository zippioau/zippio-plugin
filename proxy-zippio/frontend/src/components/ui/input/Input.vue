<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { useAttrs } from 'vue';
import { useVModel } from '@vueuse/core';
import type { InputVariants } from '.';

defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<{
  size?: InputVariants['size'];
  defaultValue?: string | number;
  modelValue?: string | number | null;
  class?: HTMLAttributes['class'];
}>(), {
  size: 'default',
});

const emits = defineEmits<{
  (e: 'update:modelValue', payload: string | number | null): void;
}>();

const attrs = useAttrs();

const modelValue = useVModel(props, 'modelValue', emits, {
  passive: true,
  defaultValue: props.defaultValue,
});
</script>

<template>
  <input
    v-bind="attrs"
    v-model="modelValue"
    data-slot="input"
    :data-size="props.size"
    :class="['ui-input', props.class]"
  >
</template>

<style>
.ui-input {
  display: flex;
  padding-block: 0;
  width: 100%;
  min-width: 0;
  border: 1px solid var(--input-border);
  border-radius: var(--input-radius);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  background-color: var(--input);
  color: var(--input-foreground);
  transition-property: color;
  outline: none;
}

.ui-input::placeholder {
  color: var(--muted-foreground);
}

.ui-input::selection {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-input:disabled {
  pointer-events: none;
  cursor: not-allowed;
  opacity: 0.5;
}

.ui-input:focus-visible {
  border-color: var(--primary);
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--primary) 50%, transparent);
}

.ui-input[aria-invalid='true'] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--destructive) 20%, transparent);
}
.dark .ui-input[aria-invalid="true"] {
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 40%, transparent);
}

/* Sizes */

.ui-input[data-size="default"] {
  padding-inline: calc(var(--spacing) * 2);
  height: calc(var(--input-height));
}
.ui-input[data-size="default"]:has(+ .ui-input-password-toggle) {
  padding-right: calc(var(--spacing) * 8);
}
</style>
