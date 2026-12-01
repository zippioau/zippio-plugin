<script setup lang="ts">
import type { SelectContentEmits, SelectContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
  SelectContent,
  SelectPortal,
  SelectViewport,
  useForwardPropsEmits,
} from 'reka-ui';

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(defineProps<SelectContentProps & {
  class?: HTMLAttributes['class'];
}>(), {
  position: 'popper',
});
const emits = defineEmits<SelectContentEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
  <SelectPortal>
    <SelectContent
      data-slot="select-content"
      v-bind="{ ...forwarded, ...$attrs }"
      :bodyLock="false"
      :class="[
        'ui-select-content',
        position === 'popper' && 'ui-select-content--popper',
        props.class,
      ]"
    >
      <SelectViewport
        :class="[
          'ui-select-content__viewport',
          position === 'popper' && 'ui-select-content__viewport--popper',
        ]"
      >
        <slot />
      </SelectViewport>
    </SelectContent>
  </SelectPortal>
</template>

<style>
.ui-select-content {
  position: relative;
  min-width: 8rem;
  max-height: 14rem;
  border-radius: var(--input-radius);
  border: 1px solid var(--input-border);
  background-color: var(--popover);
  color: var(--popover-foreground);
  box-shadow: var(--shadow-md);
  scrollbar-width: thin;
  overflow-x: hidden;
  overflow-y: auto;
  z-index: 50;
}

.ui-select-content::-webkit-scrollbar {
  display: block;
}

.ui-select-content--popper[data-side='bottom'] {
  margin-top: -1px;
}
.ui-select-content--popper[data-side='top'] {
  margin-bottom: -1px;
}
.ui-select-content--popper[data-side='left'] {
  margin-right: -1px;
}
.ui-select-content--popper[data-side='right'] {
  margin-left: -1px;
}

.ui-select-content__viewport {
  padding-block: var(--spacing);
}
.ui-select-content__viewport--popper {
  width: 100%;
  min-width: var(--reka-select-trigger-width);
  height: var(--reka-select-trigger-height);
  scroll-margin-top: 0.25rem;
  scroll-margin-bottom: 0.25rem;
}
</style>
