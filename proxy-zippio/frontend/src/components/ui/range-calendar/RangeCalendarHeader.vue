<script lang="ts" setup>
import type { RangeCalendarHeaderProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { RangeCalendarHeader, useForwardProps } from 'reka-ui';

const props = defineProps<RangeCalendarHeaderProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarHeader
    data-slot="range-calendar-header"
    :class="['ui-range-calendar__header', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </RangeCalendarHeader>
</template>

<style>
.ui-range-calendar__header {
  display: flex;
  justify-content: center;
  align-items: center;
  position: relative;
  padding-top: var(--spacing);
  width: 100%;
}
</style>
