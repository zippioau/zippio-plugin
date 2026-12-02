<script lang="ts" setup>
import type { RangeCalendarNextProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronRight } from '@mdi/js';
import { RangeCalendarNext, useForwardProps } from 'reka-ui';
import { buttonVariants } from '@/components/ui/button';

const props = defineProps<RangeCalendarNextProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarNext
    data-slot="range-calendar-next-button"
    :class="[
      buttonVariants({ variant: 'secondary-outline' }),
      'ui-range-calendar__next-button',
      props.class,
    ]"
    v-bind="forwardedProps"
  >
    <slot>
      <svg-icon type="mdi" :path="mdiChevronRight" class="ui-range-calendar__icon" />
    </slot>
  </RangeCalendarNext>
</template>

<style>
.ui-range-calendar__next-button {
  position: absolute;
  right: var(--spacing);
  padding: 0;
  width: 1.75rem;
  height: 1.75rem;
  background-color: transparent;
  opacity: 0.5;
}

.ui-range-calendar__next-button:hover {
  opacity: 1;
}

.ui-range-calendar__icon {
  width: 1rem;
  height: 1rem;
}
</style>
