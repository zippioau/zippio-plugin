<script setup lang="ts">
import type { CheckboxRootEmits, CheckboxRootProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiCheck } from '@mdi/js';
import { CheckboxIndicator, CheckboxRoot, useForwardPropsEmits } from 'reka-ui';

const props = defineProps<CheckboxRootProps & { class?: HTMLAttributes['class'] }>();
const emits = defineEmits<CheckboxRootEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <CheckboxRoot
    data-slot="checkbox"
    v-bind="forwarded"
    :class="['ui-checkbox', props.class]"
  >
    <CheckboxIndicator
      data-slot="checkbox-indicator"
      class="ui-checkbox-indicator"
    >
      <slot>
        <svg-icon type="mdi" :path="mdiCheck" class="ui-checkbox-icon" />
      </slot>
    </CheckboxIndicator>
  </CheckboxRoot>
</template>

<style>
.ui-checkbox {
  width: 1rem;
  height: 1rem;
  flex-shrink: 0;
  border: 1px solid var(--input-border);
  border-radius: var(--input-radius);
  background-color: var(--input);
  box-shadow: var(--shadow-xs);
  transition-property: box-shadow;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 150ms;
  outline: none;
  cursor: pointer;
}

.ui-checkbox[data-state="checked"] {
  border-color: var(--primary);
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-checkbox:focus-visible {
  border-color: var(--ring);
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent);
}

.ui-checkbox[aria-invalid="true"] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--destructive) 20%, transparent);
}
.dark .ui-checkbox[aria-invalid="true"] {
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--destructive) 40%, transparent);
}

.ui-checkbox:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}

.ui-checkbox-indicator {
  display: grid;
  place-content: center;
  color: currentColor;
  transition: none;
}

.ui-checkbox-icon {
  width: 0.875rem;
  height: 0.875rem;
}
</style>
