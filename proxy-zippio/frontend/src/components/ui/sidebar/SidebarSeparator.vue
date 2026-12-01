<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Separator } from '@/components/ui/separator';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <Separator
    data-slot="sidebar-separator"
    data-sidebar="separator"
    :class="['ui-sidebar-separator', props.class]"
  >
    <slot />
  </Separator>
</template>

<style>
.ui-sidebar-separator {
  margin: 0 calc(var(--spacing) * 2);
  width: auto;
  background: var(--sidebar-border);
}
</style>
