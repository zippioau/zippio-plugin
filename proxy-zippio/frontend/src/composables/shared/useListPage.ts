import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { parseDate } from '@internationalized/date';
import { DEFAULT_PER_PAGE } from '@/lib/constants';

export type DateRange = {
  start: { toDate(timezone: string): Date } | undefined;
  end: { toDate(timezone: string): Date } | undefined;
};

export interface ListPageQueryParams {
  page?: number;
  per_page?: number;
  [key: string]: any;
}

export function useListPage() {
  const route = useRoute();
  const router = useRouter();

  const currentPage = ref<number>(1);
  const perPage = ref<number>(DEFAULT_PER_PAGE);

  const dateRangeToIso = (range: DateRange | undefined): { from: string | undefined; to: string | undefined } => {
    return {
      from: range?.start ? range.start.toDate('UTC').toISOString().split('T')[0] : undefined,
      to: range?.end ? range.end.toDate('UTC').toISOString().split('T')[0] : undefined,
    };
  };

  const parseDateRangeFromQuery = (fromParam: string | undefined, toParam: string | undefined): DateRange | undefined => {
    if (!fromParam || !toParam) return undefined;
    try {
      return {
        start: parseDate(fromParam),
        end: parseDate(toParam),
      };
    } catch (error: any) {
      return undefined;
    }
  };

  const initPaginationFromQuery = (): void => {
    const query = route.query;
    currentPage.value = query.page ? parseInt(query.page as string) : 1;
    perPage.value = query.per_page ? parseInt(query.per_page as string) : DEFAULT_PER_PAGE;
  };

  const buildBaseQuery = (): Record<string, any> => {
    const query: Record<string, any> = {};
    if (currentPage.value > 1) query.page = currentPage.value;
    if (perPage.value !== DEFAULT_PER_PAGE) query.per_page = perPage.value;
    return query;
  };

  const pushQuery = (query: Record<string, any>): void => {
    router.replace({ query });
  };

  const applyQuery = (query: Record<string, any>): void => {
    currentPage.value = 1;
    pushQuery(query);
  };

  const changePageQuery = (page: number, currentQuery: Record<string, any>): void => {
    currentPage.value = page;
    const query = { ...currentQuery };
    if (page > 1) {
      query.page = page;
    } else {
      delete query.page;
    }
    pushQuery(query);
  };

  return {
    route,
    router,
    currentPage,
    perPage,
    dateRangeToIso,
    parseDateRangeFromQuery,
    initPaginationFromQuery,
    buildBaseQuery,
    pushQuery,
    applyQuery,
    changePageQuery,
  };
}
