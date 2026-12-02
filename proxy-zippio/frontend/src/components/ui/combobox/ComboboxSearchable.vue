<script setup lang="ts">
import { ref, watch, computed } from 'vue';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronDown } from '@mdi/js';
import { Button } from '@/components/ui/button';
import {
  Combobox,
  ComboboxAnchor,
  ComboboxEmpty,
  ComboboxGroup,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
  ComboboxTrigger,
} from '@/components/ui/combobox';

interface ComboboxOption {
  id: number;
  name: string;
}

interface Props {
  modelValue: ComboboxOption | null;
  options: ComboboxOption[];
  placeholder?: string;
  searchPlaceholder?: string;
  emptyMessage?: string;
  isLoading?: boolean;
  isSearching?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Select...',
  searchPlaceholder: 'Search...',
  emptyMessage: 'No matches found',
  isLoading: false,
  isSearching: false,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: ComboboxOption | null): void;
  (e: 'update:searchQuery', query: string): void;
}>();

const searchQuery = ref('');

watch(searchQuery, (query) => {
  emit('update:searchQuery', query);
});

const onChange = (value: ComboboxOption | null) => {
  emit('update:modelValue', value);
};

const filteredOptions = computed(() => {
  return props.options;
});
</script>

<template>
  <Combobox :model-value="modelValue" @update:model-value="onChange">
    <ComboboxAnchor as-child>
      <ComboboxTrigger as-child class="w-full text-overflow-ellipsis overflow-hidden">
        <Button variant="secondary-outline" class="justify-between">
          <span v-if="modelValue" class="text-left truncate">{{ modelValue.name }}</span>
          <span v-else class="text-muted-foreground">{{ placeholder }}</span>
          <svg-icon type="mdi" :path="mdiChevronDown" class="size-4 text-muted-foreground opacity-50" />
        </Button>
      </ComboboxTrigger>
    </ComboboxAnchor>
    <ComboboxList>
      <div class="sticky top-0 z-10 bg-white dark:bg-slate-800 p-2">
        <ComboboxInput v-model="searchQuery" :placeholder="searchPlaceholder" />
      </div>
      <div class="max-h-56 overflow-auto custom-scrollbar">
        <ComboboxEmpty class="px-3 py-2">{{ emptyMessage }}</ComboboxEmpty>
        <ComboboxGroup>
          <ComboboxItem
            v-for="option in filteredOptions"
            :key="option.id"
            :value="option"
          >{{ option.name }}</ComboboxItem>
        </ComboboxGroup>
      </div>
    </ComboboxList>
  </Combobox>
</template>

<style scoped>
.custom-scrollbar {
  scrollbar-width: thin;
}
</style>
