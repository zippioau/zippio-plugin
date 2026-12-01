<script lang="ts" setup>
import type { CalendarNextProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronRight } from '@mdi/js';
import { CalendarNext, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarNextProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarNext
    data-slot="calendar-next-button"
    :class="['ui-calendar-nav-button', 'ui-calendar-nav-button--next', props.class]"
    v-bind="forwardedProps"
  >
    <slot>
      <svg-icon type="mdi" :path="mdiChevronRight" class="ui-calendar-nav-button__icon" />
    </slot>
  </CalendarNext>
</template>

<style>
.ui-calendar-nav-button {
  position: absolute;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  width: 1.75rem;
  height: 1.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background-color: transparent;
  transition: opacity 0.15s ease, background-color 0.15s ease, color 0.15s ease;
  opacity: 0.5;
  cursor: pointer;
}

.ui-calendar-nav-button:hover {
  background-color: var(--accent);
  color: var(--accent-foreground);
  opacity: 1;
}

.ui-calendar-nav-button:focus-visible {
  box-shadow: 0 0 0 1px var(--ring);
  outline: none;
}

.ui-calendar-nav-button:disabled {
  pointer-events: none;
  opacity: 0.5;
}

.ui-calendar-nav-button--next {
  right: var(--spacing);
}

.ui-calendar-nav-button__icon {
  width: 1rem;
  height: 1rem;
}
</style>
