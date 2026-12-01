<script lang="ts" setup>
import type { CalendarGridProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarGrid, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarGridProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarGrid
    data-slot="calendar-grid"
    :class="['ui-calendar-grid', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarGrid>
</template>

<style>
.ui-calendar-grid {
  width: 100%;
  border-collapse: collapse;
}

.ui-calendar-grid > * + * {
  margin-left: var(--spacing);
}
</style>
