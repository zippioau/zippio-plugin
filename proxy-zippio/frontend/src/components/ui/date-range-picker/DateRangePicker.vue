<script setup lang="ts">
import { getLocalTimeZone } from '@internationalized/date';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiCalendarBlankOutline } from '@mdi/js';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { RangeCalendar } from '@/components/ui/range-calendar';
import type { DateRange } from 'reka-ui';

const formatDate = (date: Date) => date.toLocaleDateString('en-US', { day: '2-digit', month: '2-digit', year: 'numeric' });

const props = withDefaults(defineProps<{
  modelValue?: DateRange;
  placeholder?: string;
}>(), {
  placeholder: 'Select date range',
});

const emit = defineEmits<{
  (e: 'update:modelValue', v: DateRange | undefined): void;
}>();

const value = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val),
});

const locale = 'en-US';
const firstDayOfWeek = 0;
</script>

<template>
  <Popover>
    <PopoverTrigger as-child>
      <Button
        variant="secondary-outline"
        class="ui-date-range-picker__trigger"
        :class="{ 'ui-date-range-picker__trigger--empty': !value }"
      >
        <svg-icon type="mdi" :path="mdiCalendarBlankOutline" class="ui-date-range-picker__icon" />
        <template v-if="value?.start">
          <template v-if="value.end">{{ formatDate(value.start.toDate(getLocalTimeZone())) }} - {{ formatDate(value.end.toDate(getLocalTimeZone())) }}</template>
          <template v-else>{{ formatDate(value.start.toDate(getLocalTimeZone())) }}</template>
        </template>
        <template v-else>{{ placeholder }}</template>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="ui-date-range-picker__content">
      <RangeCalendar
        v-model="value"
        initial-focus
        :number-of-months="2"
        :locale="locale"
        :first-day-of-week="firstDayOfWeek"
      />
    </PopoverContent>
  </Popover>
</template>

<style>
.ui-date-range-picker__trigger {
  justify-content: flex-start;
  width: 100%;
  text-align: left;
  font-weight: var(--font-weight-normal);
}

.ui-date-range-picker__trigger--empty {
  color: hsl(var(--muted-foreground));
}

.ui-date-range-picker__icon {
  width: 1rem;
  height: 1rem;
}

.ui-date-range-picker__content {
  padding: 0;
  width: auto;
}
</style>
