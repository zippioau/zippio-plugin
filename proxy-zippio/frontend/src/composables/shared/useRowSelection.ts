import { ref, computed } from 'vue';
import type { Ref, ComputedRef } from 'vue';

export function useRowSelection<T extends { id: number }>(items: Ref<T[]> | ComputedRef<T[]>) {
  const selectedIds = ref<number[]>([]);

  const allSelected = computed(() => {
    return items.value.length > 0 && selectedIds.value.length === items.value.length;
  });

  const toggleSelectAll = () => {
    if (allSelected.value) {
      selectedIds.value = [];
    } else {
      selectedIds.value = items.value.map(item => item.id);
    }
  };

  const isSelected = (id: number) => selectedIds.value.includes(id);

  const setSelected = (id: number, value: boolean) => {
    if (value && !selectedIds.value.includes(id)) {
      selectedIds.value.push(id);
    } else if (!value) {
      const idx = selectedIds.value.indexOf(id);
      if (idx !== -1) selectedIds.value.splice(idx, 1);
    }
  };

  const onRowClick = (row: T, event: MouseEvent) => {
    const target = event.target as HTMLElement | null;
    if (!target) return;
    if (target.closest('button, a, input, label, svg, path')) return;
    setSelected(row.id, !isSelected(row.id));
  };

  const clearSelection = () => {
    selectedIds.value = [];
  };

  return {
    selectedIds,
    allSelected,
    toggleSelectAll,
    isSelected,
    setSelected,
    onRowClick,
    clearSelection,
  };
}
