<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import { Skeleton } from '@/components/ui/skeleton';

const props = defineProps<{
  showIcon?: boolean;
  class?: HTMLAttributes['class'];
}>();

const width = computed(() => {
  return `${Math.floor(Math.random() * 40) + 50}%`;
});
</script>

<template>
  <div
    data-slot="sidebar-menu-skeleton"
    data-sidebar="menu-skeleton"
    :class="['ui-sidebar-menu-skeleton', props.class]"
  >
    <Skeleton
      v-if="showIcon"
      class="ui-sidebar-menu-skeleton-icon"
      data-sidebar="menu-skeleton-icon"
    />

    <Skeleton
      class="ui-sidebar-menu-skeleton-text"
      data-sidebar="menu-skeleton-text"
      :style="{ '--skeleton-width': width }"
    />
  </div>
</template>

<style>
.ui-sidebar-menu-skeleton {
  display: flex;
  height: 2rem;
  align-items: center;
  gap: calc(var(--spacing) * 2);
  padding: 0 calc(var(--spacing) * 2);
  border-radius: var(--radius-md);
}
.ui-sidebar-menu-skeleton-icon {
  width: 1rem;
  height: 1rem;
  border-radius: var(--radius-md);
}
.ui-sidebar-menu-skeleton-text {
  max-width: var(--skeleton-width);
  height: 1rem;
  flex: 1 1 0%;
}
</style>
