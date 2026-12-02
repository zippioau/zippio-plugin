<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiCalendarBlankOutline } from '@mdi/js';
import { Calendar } from '@/components/ui/calendar';
import { Button } from '@/components/ui/button';
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover';
import { parseDate } from '@internationalized/date';

const toLocalDateString = (d: Date) => {
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
};

const props = withDefaults(defineProps<{
  modelValue?: Date | string | null;
  placeholder?: string;
  disabled?: boolean | ((date: Date) => boolean);
  minDate?: Date;
  maxDate?: Date;
  format?: (date: Date) => string;
  buttonClass?: string;
}>(), {
  placeholder: 'Select date',
  disabled: false,
});

const emit = defineEmits<{
  'update:modelValue': [value: Date | null];
}>();

const isOpen = ref(false);
const selectedDate = ref<any>(undefined);

watch(() => props.modelValue, (newValue) => {
  if (newValue) {
    try {
      const date = newValue instanceof Date ? newValue : new Date(newValue);
      if (!isNaN(date.getTime())) {
        // use local date parts to avoid UTC shift from toISOString()
        selectedDate.value = parseDate(toLocalDateString(date));
      } else {
        selectedDate.value = undefined;
      }
    } catch (error) {
      console.error('Error parsing date:', error);
      selectedDate.value = undefined;
    }
  } else {
    selectedDate.value = undefined;
  }
}, { immediate: true });

const displayValue = computed(() => {
  if (!selectedDate.value) {
    return props.placeholder;
  }

  const date = new Date(selectedDate.value.year, selectedDate.value.month - 1, selectedDate.value.day);

  if (props.format) {
    return props.format(date);
  }

  return date.toLocaleDateString('en-US', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
});

const minDateValue = computed(() => {
  if (!props.minDate) return undefined;
  const date = props.minDate;
  return parseDate(toLocalDateString(date));
});

const maxDateValue = computed(() => {
  if (!props.maxDate) return undefined;
  const date = props.maxDate;
  return parseDate(toLocalDateString(date));
});

/**
 * Handle date selection
 * @param value - Selected date value
 */
const handleDateSelect = (value: any) => {
  if (value) {
    const date = new Date(value.year, value.month - 1, value.day);
    emit('update:modelValue', date);
    isOpen.value = false;
  } else {
    emit('update:modelValue', null);
  }
};
</script>

<template>
  <Popover v-model:open="isOpen" class="ui-date-picker">
    <PopoverTrigger as-child>
      <Button
        variant="secondary-outline"
        :class="[
          'ui-date-picker__trigger',
          !props.modelValue && 'ui-date-picker__trigger--placeholder',
          props.buttonClass
        ]"
      >
        <svg-icon type="mdi" :path="mdiCalendarBlankOutline" class="ui-date-picker__icon" />
        {{ displayValue }}
      </Button>
    </PopoverTrigger>
    <PopoverContent class="ui-date-picker__content" align="start">
      <Calendar
        v-model="selectedDate"
        :disabled="typeof props.disabled === 'function' ? false : props.disabled"
        :min-value="minDateValue"
        :max-value="maxDateValue"
        @update:model-value="handleDateSelect"
      />
    </PopoverContent>
  </Popover>
</template>

<style>
.ui-date-picker {
  display: inline-block;
}

.ui-date-picker__trigger {
  justify-content: flex-start;
  width: 100%;
  text-align: left;
  font-weight: var(--font-weight-normal);
}

.ui-date-picker__trigger--placeholder {
  color: var(--muted-foreground);
}

.ui-date-picker__icon {
  width: 1rem;
  height: 1rem;
}

.ui-date-picker__content {
  padding: 0;
  width: auto;
}
</style>
