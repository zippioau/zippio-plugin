<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { DialogClose } from 'reka-ui';
import { Button } from '@/components/ui/button';

const props = withDefaults(defineProps<{
  class?: HTMLAttributes['class'];
  showCloseButton?: boolean;
}>(), {
  showCloseButton: false,
});
</script>

<template>
  <div
    data-slot="dialog-footer"
    :class="['ui-dialog-footer', props.class]"
  >
    <slot />
    <DialogClose v-if="showCloseButton" as-child>
      <Button variant="secondary-outline">Close</Button>
    </DialogClose>
  </div>
</template>

<style>
.ui-dialog-footer {
  display: flex;
  flex-direction: column-reverse;
  gap: calc(var(--spacing) * 2);
}

@media (min-width: 40rem) {
  .ui-dialog-footer {
    flex-direction: row;
    justify-content: flex-end;
  }
}
</style>
