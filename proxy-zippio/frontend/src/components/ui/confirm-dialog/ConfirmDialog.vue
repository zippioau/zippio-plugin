<script setup lang="ts">
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

const props = withDefaults(defineProps<{
  open: boolean;
  title: string;
  description?: string;
  cancelLabel?: string;
  confirmLabel?: string;
  loading?: boolean;
}>(), {
  description: undefined,
  cancelLabel: 'Cancel',
  confirmLabel: 'Confirm',
  loading: false,
});

const emit = defineEmits<{
  'update:open': [value: boolean];
  confirm: [];
}>();
</script>

<template>
  <AlertDialog :open="props.open" @update:open="emit('update:open', $event)">
    <AlertDialogContent>
      <AlertDialogHeader>
        <AlertDialogTitle>{{ props.title }}</AlertDialogTitle>
        <AlertDialogDescription v-if="props.description || $slots.description">
          <slot name="description">{{ props.description }}</slot>
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel as-child>
          <Button variant="secondary-outline" :disabled="props.loading">
            {{ props.cancelLabel }}
          </Button>
        </AlertDialogCancel>
        <AlertDialogAction as-child>
          <Button variant="primary" @click="emit('confirm')" :disabled="props.loading">
            <Spinner v-if="props.loading" />
            {{ props.confirmLabel }}
          </Button>
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>
