<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { AvatarRoot } from 'reka-ui';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>

<template>
  <AvatarRoot
    data-slot="avatar"
    :class="['ui-avatar', props.class]"
  >
    <slot />
  </AvatarRoot>
</template>

<style>
.ui-avatar {
  position: relative;
  display: flex;
  width: 2.75rem;
  height: 2.75rem;
  flex-shrink: 0;
  border: 1px solid #63666a;
  border-radius: var(--radius-full);
  overflow: hidden;
}
</style>
