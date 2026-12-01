<script lang="ts" setup>
import type { RangeCalendarGridProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { RangeCalendarGrid, useForwardProps } from 'reka-ui';

const props = defineProps<RangeCalendarGridProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarGrid
    data-slot="range-calendar-grid"
    :class="['ui-range-calendar__grid', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </RangeCalendarGrid>
</template>

<style>
.ui-range-calendar__grid {
  width: 100%;
  border-collapse: collapse;
}

.ui-range-calendar__grid > * + * {
  margin-left: var(--spacing);
}
</style>
