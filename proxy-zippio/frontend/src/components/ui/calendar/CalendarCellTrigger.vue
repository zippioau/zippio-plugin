<script lang="ts" setup>
import type { CalendarCellTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarCellTrigger, useForwardProps } from 'reka-ui';

const props = withDefaults(defineProps<CalendarCellTriggerProps & { class?: HTMLAttributes['class'] }>(), {
  as: 'button',
});

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarCellTrigger
    data-slot="calendar-cell-trigger"
    :class="['ui-calendar-cell-trigger', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarCellTrigger>
</template>

<style>
.ui-calendar-cell-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  width: 2rem;
  height: 2rem;
  border: none;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  font-weight: var(--font-weight-normal);
  background-color: transparent;
  cursor: default;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.ui-calendar-cell-trigger:hover {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-calendar-cell-trigger:focus-visible {
  box-shadow: 0 0 0 1px var(--ring);
  outline: none;
}

.ui-calendar-cell-trigger[aria-selected="true"] {
  opacity: 1;
}

.ui-calendar-cell-trigger[data-today]:not([data-selected]) {
  background-color: var(--accent);
  color: var(--accent-foreground);
}

.ui-calendar-cell-trigger[data-selected] {
  background-color: var(--primary);
  color: var(--primary-foreground);
  opacity: 1;
}

.ui-calendar-cell-trigger[data-selected]:hover,
.ui-calendar-cell-trigger[data-selected]:focus {
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-calendar-cell-trigger[data-disabled] {
  color: var(--muted-foreground);
  opacity: 0.5;
}

.ui-calendar-cell-trigger[data-unavailable] {
  color: var(--destructive-foreground);
  text-decoration: line-through;
}

.ui-calendar-cell-trigger[data-outside-view] {
  color: var(--muted-foreground);
}
</style>
