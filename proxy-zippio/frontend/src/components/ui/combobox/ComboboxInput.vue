<script setup lang="ts">
import type { ComboboxInputEmits, ComboboxInputProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ComboboxInput, useForwardPropsEmits } from 'reka-ui';
//import IconSearch from '@/components/icons/IconSearch.vue';

defineOptions({
  inheritAttrs: false,
});

const props = defineProps<ComboboxInputProps & {
  class?: HTMLAttributes['class'];
}>();

const emits = defineEmits<ComboboxInputEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <div
    data-slot="command-input-wrapper"
    class="ui-combobox-input-wrapper"
  >
    <ComboboxInput
      data-slot="command-input"
      :class="['ui-combobox-input', props.class]"
      v-bind="{ ...forwarded, ...$attrs }"
    >
      <slot />
    </ComboboxInput>
    <IconSearch class="ui-combobox-input__icon" />
  </div>
</template>

<style>
.ui-combobox-input-wrapper {
  position: relative;
}

.ui-combobox-input {
  display: flex;
  padding: var(--spacing) calc(var(--spacing) * 6);
  width: 100%;
  min-width: 0;
  height: 3.375rem;
  border: 1px solid var(--input-border);
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  background-color: transparent;
  transition-property: color;
  outline: none;
}

.ui-combobox-input::placeholder {
  color: var(--muted-foreground);
}

.ui-combobox-input:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.dark .ui-combobox-input {
  background-color: color-mix(in srgb, var(--input) 30%, transparent);
}

.ui-combobox-input__icon {
  position: absolute;
  right: calc(var(--spacing) * 5);
  top: 50%;
  transform: translateY(-50%);
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
  opacity: 0.5;
}
</style>
