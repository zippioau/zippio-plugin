<script lang="ts" setup>
import type { LabelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { Label } from '@/components/ui/label'
import { useFormField } from './useFormField';

const props = defineProps<LabelProps & { class?: HTMLAttributes['class'] }>();

const { error, formItemId } = useFormField();
</script>

<template>
  <Label
    data-slot="form-label"
    :data-error="!!error"
    :class="['ui-form-label', { 'ui-form-label--error': !!error }, props.class]"
    :for="formItemId"
  >
    <slot />
  </Label>
</template>

<style>
.ui-form-label--error {
  color: var(--destructive);
}
</style>
