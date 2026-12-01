<script lang="ts" setup>
import type { CalendarGridRowProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarGridRow, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarGridRowProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarGridRow
    data-slot="calendar-grid-row"
    :class="['ui-calendar-grid-row', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarGridRow>
</template>

<style>
.ui-calendar-grid-row {
  display: flex;
}

.ui-calendar-grid-row--week {
  margin-top: calc(var(--spacing) * 2);
  width: 100%;
}
</style>
