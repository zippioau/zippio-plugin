<script lang="ts" setup>
import type { HTMLAttributes } from 'vue';
import { ErrorMessage } from 'vee-validate';
import { toValue } from 'vue';
import { useFormField } from './useFormField';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const { name, formMessageId } = useFormField();
</script>

<template>
  <ErrorMessage
    :id="formMessageId"
    data-slot="form-message"
    as="div"
    :name="toValue(name)"
    :class="['ui-form-message', props.class]"
  />
</template>

<style>
.ui-form-message {
  font-size: var(--text-xs);
  line-height: var(--text-xs--line-height);
  color: var(--destructive);
}
</style>
