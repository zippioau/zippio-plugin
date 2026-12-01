<script lang="ts" setup>
import type { CalendarHeaderProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { CalendarHeader, useForwardProps } from 'reka-ui';

const props = defineProps<CalendarHeaderProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <CalendarHeader
    data-slot="calendar-header"
    :class="['ui-calendar-header', props.class]"
    v-bind="forwardedProps"
  >
    <slot />
  </CalendarHeader>
</template>

<style>
.ui-calendar-header {
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  padding-top: var(--spacing);
  width: 100%;
}
</style>
