<script lang="ts" setup>
import type { RangeCalendarPrevProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronLeft } from '@mdi/js';
import { RangeCalendarPrev, useForwardProps } from 'reka-ui';
import { buttonVariants } from '@/components/ui/button';

const props = defineProps<RangeCalendarPrevProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <RangeCalendarPrev
    data-slot="range-calendar-prev-button"
    :class="[
      buttonVariants({ variant: 'secondary-outline' }),
      'ui-range-calendar__prev-button',
      props.class,
    ]"
    v-bind="forwardedProps"
  >
    <slot>
      <svg-icon type="mdi" :path="mdiChevronLeft" class="ui-range-calendar__icon" />
    </slot>
  </RangeCalendarPrev>
</template>

<style>
.ui-range-calendar__prev-button {
  position: absolute;
  left: var(--spacing);
  padding: 0;
  width: 1.75rem;
  height: 1.75rem;
  background-color: transparent;
  opacity: 0.5;
}

.ui-range-calendar__prev-button:hover {
  opacity: 1;
}

.ui-range-calendar__icon {
  width: 1rem;
  height: 1rem;
}
</style>
