<script setup lang="ts">
import SvgIcon from '@jamescoyle/vue-icon';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuItem,
} from '@/components/ui/dropdown-menu';
import { mdiDotsVertical } from '@mdi/js';

type AnyRow = Record<string, any>;

export type Action = {
  key: string;
  label: string;
  icon: string;
  show?: (row: AnyRow) => boolean;
  onClick: (row: AnyRow) => void;
};

const props = defineProps<{
  row: AnyRow;
  actions: Action[];
}>();
</script>

<template>
  <div class="ui-table-actions">
    <div class="ui-table-actions__desktop">
      <template v-for="action in props.actions" :key="action.key">
        <Button
          v-if="action.show ? action.show(props.row) : true"
          :variant="'ghost'"
          size="icon-sm"
          :title="action.label"
          @click.stop="() => action.onClick(props.row)"
          class="ui-table-actions__button"
        >
          <svg-icon type="mdi" :path="action.icon" class="ui-table-actions__icon"></svg-icon>
        </Button>
      </template>
    </div>

    <div class="ui-table-actions__mobile">
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="ghost" size="icon-sm">
            <svg-icon type="mdi" :path="mdiDotsVertical" class="ui-table-actions__icon"></svg-icon>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <template v-for="action in props.actions" :key="action.key">
            <DropdownMenuItem
              v-if="action.show ? action.show(props.row) : true"
              @click.stop="() => action.onClick(props.row)"
            >
              <svg-icon type="mdi" :path="action.icon" class="ui-table-actions__dropdown-icon"></svg-icon>
              {{ action.label }}
            </DropdownMenuItem>
          </template>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </div>
</template>

<style>
.ui-table-actions {
  text-align: right;
}

.ui-table-actions__desktop {
  display: none;
  justify-content: flex-end;
  gap: calc(var(--spacing) * 2);
}

@media (min-width: 48rem) {
  .ui-table-actions__desktop {
    display: flex;
  }
}

.ui-table-actions__mobile {
  display: flex;
  justify-content: flex-end;
}

@media (min-width: 48rem) {
  .ui-table-actions__mobile {
    display: none;
  }
}

.ui-table-actions__button:hover {
  color: var(--primary);
}

.ui-table-actions__icon {
  width: 1rem;
  height: 1rem;
}

.ui-table-actions__dropdown-icon {
  margin-right: calc(var(--spacing) * 2);
  width: 1rem;
  height: 1rem;
}
</style>
