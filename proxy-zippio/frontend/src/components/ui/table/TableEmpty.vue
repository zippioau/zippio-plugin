<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import TableCell from './TableCell.vue';
import TableRow from './TableRow.vue';

const props = withDefaults(defineProps<{
  class?: HTMLAttributes['class'];
  colspan?: number;
}>(), {
  colspan: 1,
});

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <TableRow>
    <TableCell v-bind="delegatedProps">
      <div class="ui-table-cell__empty-content">
        <slot />
      </div>
    </TableCell>
  </TableRow>
</template>

<style>
.ui-table-cell__empty-content {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-top: calc(var(--spacing) * 10);
  padding-bottom: calc(var(--spacing) * 10);
}
</style>
