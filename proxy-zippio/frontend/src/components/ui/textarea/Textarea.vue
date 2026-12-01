<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { useVModel } from '@vueuse/core';

const props = defineProps<{
  class?: HTMLAttributes['class'];
  defaultValue?: string | number;
  modelValue?: string | number;
}>()

const emits = defineEmits<{
  (e: 'update:modelValue', payload: string | number): void;
}>()

const modelValue = useVModel(props, 'modelValue', emits, {
  passive: true,
  defaultValue: props.defaultValue,
});
</script>

<template>
  <textarea
    v-model="modelValue"
    data-slot="textarea"
    class="ui-textarea"
    :class="props.class"
  />
</template>

<style>
.ui-textarea {
  display: flex;
  field-sizing: content;
  min-height: 7.5rem;
  width: 100%;
  min-width: 0;
  border-radius: var(--input-radius);
  border: 1px solid var(--input-border);
  background-color: transparent;
  padding: calc(var(--spacing) * 2) calc(var(--spacing) * 3);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  box-shadow: var(--shadow-xs);
  transition-property: color, box-shadow;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  outline: none;
  color: inherit;
}

.ui-textarea::placeholder {
  color: var(--muted-foreground);
}

.ui-textarea:focus-visible {
  border-color: var(--ring);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--ring) 50%, transparent);
}

.ui-textarea[aria-invalid="true"] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 20%, transparent);
}

.dark .ui-textarea {
  background-color: color-mix(in srgb, var(--input) 30%, transparent);
}

.dark .ui-textarea[aria-invalid="true"] {
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 40%, transparent);
}

.ui-textarea:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}
</style>