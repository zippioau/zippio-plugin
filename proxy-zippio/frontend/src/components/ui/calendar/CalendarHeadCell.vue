<script lang="ts" setup>
import type { CalendarHeadCellProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarHeadCell, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarHeadCellProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarHeadCell
    data-slot="calendar-head-cell"
    :class="['ui-calendar-head-cell', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarHeadCell>
</template>

<style>
.ui-calendar-head-cell {
  width: 2rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  font-weight: var(--font-weight-normal);
  color: var(--muted-foreground);
}
</style>
