<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Input } from '@/components/ui/input';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <Input
    data-slot="sidebar-input"
    data-sidebar="input"
    :class="['ui-sidebar-input', props.class]"
  >
    <slot />
  </Input>
</template>

<style>
.ui-sidebar-input {
  height: 2rem;
  width: 100%;
  background: var(--surface);
  box-shadow: none;
}
</style>
