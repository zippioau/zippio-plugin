<script lang="ts" setup>
import type { CalendarCellProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarCell, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarCellProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarCell
    data-slot="calendar-cell"
    :class="['ui-calendar-cell', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarCell>
</template>

<style>
.ui-calendar-cell {
  position: relative;
  padding: 0;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  text-align: center;
}

.ui-calendar-cell:focus-within {
  position: relative;
  z-index: 20;
}

.ui-calendar-cell:has([data-selected]) {
  border-radius: var(--radius-md);
  background-color: var(--accent);
}
</style>
