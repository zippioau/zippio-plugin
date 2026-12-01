<script lang="ts" setup>
import type { RangeCalendarCellProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { RangeCalendarCell, useForwardProps } from 'reka-ui';

const props = defineProps<RangeCalendarCellProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarCell
    data-slot="range-calendar-cell"
    :class="['ui-range-calendar__cell', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </RangeCalendarCell>
</template>

<style>
.ui-range-calendar__cell {
  position: relative;
  padding: 0;
  text-align: center;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
}

.ui-range-calendar__cell:focus-within {
  position: relative;
  z-index: 20;
}

.ui-range-calendar__cell:has([data-selected]) {
  background-color: var(--accent);
}

.ui-range-calendar__cell:first-child:has([data-selected]) {
  border-top-left-radius: calc(var(--radius) - 2px);
  border-bottom-left-radius: calc(var(--radius) - 2px);
}

.ui-range-calendar__cell:last-child:has([data-selected]) {
  border-top-right-radius: calc(var(--radius) - 2px);
  border-bottom-right-radius: calc(var(--radius) - 2px);
}

.ui-range-calendar__cell:has([data-selected][data-selection-end]) {
  border-top-right-radius: calc(var(--radius) - 2px);
  border-bottom-right-radius: calc(var(--radius) - 2px);
}

.ui-range-calendar__cell:has([data-selected][data-selection-start]) {
  border-top-left-radius: calc(var(--radius) - 2px);
  border-bottom-left-radius: calc(var(--radius) - 2px);
}
</style>
