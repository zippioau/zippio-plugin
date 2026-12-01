<script setup lang="ts">
import type { SelectLabelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { SelectLabel } from 'reka-ui';

const props = defineProps<SelectLabelProps & { class?: HTMLAttributes['class'] }>();
</script>

<template>
  <SelectLabel
    data-slot="select-label"
    :class="['ui-select-label', props.class]"
  >
    <slot />
  </SelectLabel>
</template>

<style>
.ui-select-label {
  padding: calc(var(--spacing) * 1.5) calc(var(--spacing) * 2);
  font-size: var(--text-sm);
  font-weight: var(--font-weight-medium);
}
</style>
