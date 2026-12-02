<script setup lang="ts">
import { watch } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import t from '@/lib/translations';
import type {
  ProxyAlertSettings,
  ProxyAlertSettingsFormSubmit,
  UpdateProxyAlertSettingsPayload,
} from '@/types/proxy-alert-settings.types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
  initialData?: ProxyAlertSettings | null;
}>(), {
  errorMessage: null,
  isSubmitting: false,
  initialData: null,
});

const emit = defineEmits<{
  (e: 'submit', value: ProxyAlertSettingsFormSubmit): void;
}>();

const formSchema = toTypedSchema(z.object({
  recipient_one: z.string().trim().email('Enter a valid email for recipient one'),
  recipient_two: z.string().trim().email('Enter a valid email for recipient two'),
  throttle_minutes: z.coerce.number().int().min(1, 'Throttle must be at least 1 minute').max(1440, 'Throttle cannot exceed 1440 minutes'),
}).superRefine((values, ctx) => {
  if (values.recipient_one === values.recipient_two) {
    ctx.addIssue({
      code: z.ZodIssueCode.custom,
      path: ['recipient_two'],
      message: 'Recipient two must differ from recipient one',
    });
  }
}));

const buildInitialValues = (data: ProxyAlertSettings | null) => ({
  recipient_one: data?.recipient_one ?? '',
  recipient_two: data?.recipient_two ?? '',
  throttle_minutes: data?.throttle_minutes ?? 60,
});

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialData),
});

watch(() => props.initialData, (data) => {
  resetForm({ values: buildInitialValues(data) });
});

const onSubmit = handleSubmit((values) => {
  const payload: UpdateProxyAlertSettingsPayload = {
    recipient_one: values.recipient_one.trim(),
    recipient_two: values.recipient_two.trim(),
    throttle_minutes: values.throttle_minutes,
  };

  emit('submit', { payload });
});
</script>

<template>
  <form class="proxy-alerts-form" @submit.prevent="onSubmit">
    <Card>
      <CardHeader>
        <CardTitle>Recipients</CardTitle>
      </CardHeader>
      <CardContent class="proxy-alerts-form__section">
        <FormField v-slot="{ componentField }" name="recipient_one">
          <FormItem>
            <FormLabel>Recipient one</FormLabel>
            <FormControl>
              <Input type="email" autocomplete="off" placeholder="ops-one@example.com" v-bind="componentField" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="recipient_two">
          <FormItem>
            <FormLabel>Recipient two</FormLabel>
            <FormControl>
              <Input type="email" autocomplete="off" placeholder="ops-two@example.com" v-bind="componentField" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="throttle_minutes">
          <FormItem>
            <FormLabel>Throttle (minutes)</FormLabel>
            <FormControl>
              <Input type="number" min="1" max="1440" autocomplete="off" v-bind="componentField" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <div v-if="errorMessage" class="proxy-alerts-form__error">{{ t(errorMessage) }}</div>

    <Button type="submit" class="proxy-alerts-form__submit" :disabled="isSubmitting">
      <Spinner v-if="isSubmitting" class="proxy-alerts-form__spinner" />
      <span v-else>Save settings</span>
    </Button>
  </form>
</template>

<style scoped>
.proxy-alerts-form {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  max-width: 40rem;
}

.proxy-alerts-form__section {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.proxy-alerts-form__error {
  color: var(--destructive);
}

.proxy-alerts-form__spinner {
  width: 1rem;
  height: 1rem;
}

.proxy-alerts-form__submit {
  align-self: flex-start;
  width: fit-content;
}
</style>