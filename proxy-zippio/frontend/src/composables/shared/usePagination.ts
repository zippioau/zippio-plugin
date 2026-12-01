import { computed } from 'vue';
import type { Ref } from 'vue';
import type { ApiResponse } from '@/types';

type PaginationData = ApiResponse['pagination'];

export function usePagination(paginationData: Ref<PaginationData | null>, currentPage: Ref<number>) {
  const pageNumbers = computed<number[]>(() => {
    if (!paginationData.value) return [];
    const total = paginationData.value.last_page ?? 1;
    const current = currentPage.value;
    const maxButtons = 5;
    let start = Math.max(1, Math.min(current - Math.floor(maxButtons / 2), total - (maxButtons - 1)));
    start = Math.max(1, start);
    const end = Math.min(total, start + maxButtons - 1);
    if (end - start + 1 < maxButtons) {
      start = Math.max(1, end - maxButtons + 1);
    }
    const arr: number[] = [];
    for (let i = start; i <= end; i++) arr.push(i);
    return arr;
  });

  return { pageNumbers };
}
