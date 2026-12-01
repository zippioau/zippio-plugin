<script setup lang="ts">
import { useVModel } from '@vueuse/core';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiEyeOutline, mdiEyeOffOutline } from '@mdi/js';

const props = defineProps<{
  modelValue?: boolean;
}>();

const emits = defineEmits<{
  (e: 'update:modelValue', payload: boolean): void;
}>();

const visible = useVModel(props, 'modelValue', emits, {
  passive: true,
  defaultValue: false,
});
</script>

<template>
  <button
    type="button"
    class="ui-input-password-toggle"
    @click="visible = !visible"
  >
    <SvgIcon
      type="mdi"
      :path="visible ? mdiEyeOffOutline : mdiEyeOutline"
      class="ui-input-password-toggle__icon"
    />
  </button>
</template>

<style>
.ui-input-password-toggle {
  position: absolute;
  right: 0;
  top: 50%;
  transform: translateY(-50%);
  display: inline-flex;
  justify-content: center;
  align-items: center;
  padding: 0;
  border: none;
  background: transparent;
  cursor: pointer;
}
.ui-input[data-size="default"] + .ui-input-password-toggle {
  width: calc(var(--spacing) * 8);
  height: calc(var(--input-height));
}

.ui-input-password-toggle__icon {
  width: 1rem;
  height: 1rem;
  opacity: 0.5;
}
</style>
