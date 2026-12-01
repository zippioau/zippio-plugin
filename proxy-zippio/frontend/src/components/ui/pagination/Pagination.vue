<script setup lang="ts">
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiChevronLeft, mdiChevronRight } from '@mdi/js';
import { Button } from '@/components/ui/button';
import type { ApiResponse } from '@/types';

type PaginationData = ApiResponse['pagination'];

defineProps<{
  pagination: PaginationData | null;
  currentPage: number;
  pageNumbers: number[];
}>();

defineEmits<{
  (e: 'change', page: number): void;
}>();
</script>

<template>
  <div v-if="pagination && pagination.last_page > 1" class="ui-pagination">
    <Button
      v-if="currentPage > 1"
      variant="primary-outline"
      @click="$emit('change', currentPage - 1)"
    >
      <svg-icon type="mdi" :path="mdiChevronLeft" class="ui-pagination__icon" />
    </Button>

    <div class="ui-pagination__pages">
      <Button
        v-for="page in pageNumbers"
        :key="page"
        :variant="page === currentPage ? 'primary' : 'primary-outline'"
        @click="$emit('change', page)"
        class="ui-pagination__button"
      >{{ page }}</Button>
    </div>

    <Button
      v-if="currentPage < pagination?.last_page"
      variant="primary-outline"
      @click="$emit('change', currentPage + 1)"
    >
      <svg-icon type="mdi" :path="mdiChevronRight" class="ui-pagination__icon" />
    </Button>
  </div>
</template>

<style>
.ui-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: var(--spacing);
}

.ui-pagination__pages {
  display: flex;
  gap: var(--spacing);
}

.ui-pagination__icon {
  width: 1rem;
  height: 1rem;
}

.ui-pagination__button {
  min-width: 2rem;
}
</style>
