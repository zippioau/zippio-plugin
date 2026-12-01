<script setup lang="ts">
import type { AlertDialogCancelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { AlertDialogCancel } from 'reka-ui';

const props = defineProps<AlertDialogCancelProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');
</script>

<template>
  <AlertDialogCancel
    v-bind="delegatedProps"
    :class="['ui-alert-dialog__cancel', props.class]"
  >
    <slot />
  </AlertDialogCancel>
</template>

<style>
.ui-alert-dialog__cancel {
  margin-top: calc(var(--spacing) * 2);
}

@media (min-width: 40rem) {
  .ui-alert-dialog__cancel {
    margin-top: 0;
  }
}
</style>
