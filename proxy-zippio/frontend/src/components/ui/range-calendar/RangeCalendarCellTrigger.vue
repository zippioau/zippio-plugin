<script lang="ts" setup>
import type { RangeCalendarCellTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { RangeCalendarCellTrigger, useForwardProps } from 'reka-ui';
import { buttonVariants } from '@/components/ui/button';

const props = withDefaults(defineProps<RangeCalendarCellTriggerProps & { class?: HTMLAttributes['class'] }>(), {
  as: "button",
});

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarCellTrigger
    data-slot="range-calendar-trigger"
    :class="[
      buttonVariants({ variant: 'ghost' }),
      'ui-range-calendar__trigger',
      props.class,
    ]"
    v-bind="forwardedProps"
  >
    <slot />
  </RangeCalendarCellTrigger>
</template>

<style>
.ui-range-calendar__trigger {
  padding: 0;
  width: 2rem;
  height: 2rem;
  font-weight: var(--font-weight-normal);
}

.ui-range-calendar__trigger[data-selected] {
  opacity: 1;
}

.ui-range-calendar__trigger[data-today]:not([data-selected]) {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-range-calendar__trigger[data-selection-start] {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-range-calendar__trigger[data-selection-start]:hover,
.ui-range-calendar__trigger[data-selection-start]:focus {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-range-calendar__trigger[data-selection-end] {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-range-calendar__trigger[data-selection-end]:hover,
.ui-range-calendar__trigger[data-selection-end]:focus {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-range-calendar__trigger[data-outside-view] {
  color: var(--muted-foreground);
}

.ui-range-calendar__trigger[data-disabled] {
  color: var(--muted-foreground);
  opacity: 0.5;
}

.ui-range-calendar__trigger[data-unavailable] {
  text-decoration: line-through;
  color: var(--destructive-foreground);
}
</style>
