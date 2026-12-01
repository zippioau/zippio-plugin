<script setup lang="ts">
import type { ComboboxViewportProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ComboboxViewport, useForwardProps } from 'reka-ui';

const props = defineProps<ComboboxViewportProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardProps(delegatedProps);
</script>

<template>
  <ComboboxViewport
    data-slot="combobox-viewport"
    v-bind="forwarded"
    :class="['ui-combobox-viewport', props.class]"
  >
    <slot />
  </ComboboxViewport>
</template>

<style>
.ui-combobox-viewport {
  max-height: 18.75rem;
  scroll-padding-block: var(--spacing);
  overflow-x: hidden;
  overflow-y: auto;
}
</style>
