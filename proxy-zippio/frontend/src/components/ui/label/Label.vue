<script setup lang="ts">
import type { LabelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { Label } from 'reka-ui';

const props = defineProps<LabelProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <Label
    data-slot="label"
    v-bind="delegatedProps"
    :class="['ui-label', props.class]"
  >
    <slot />
  </Label>
</template>

<style>
.ui-label {
  display: flex;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  font-size: var(--text-sm);
  line-height: 1;
  user-select: none;
}

/* group-data-[disabled=true]:pointer-events-none group-data-[disabled=true]:opacity-50 */
.group[data-disabled='true'] .ui-label {
  pointer-events: none;
  opacity: 0.5;
}

/* peer-disabled:cursor-not-allowed peer-disabled:opacity-50 */
.peer:disabled ~ .ui-label {
  cursor: not-allowed;
  opacity: 0.5;
}
</style>
