<script setup lang="ts">
import { watch } from 'vue';
import { useFieldArray, useForm } from 'vee-validate';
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
  recipients: z
    .array(z.string().trim().email('Enter a valid email address'))
    .min(1, 'Add at least one recipient')
    .max(10, 'You can add up to 10 recipients')
    .superRefine((values, ctx) => {
      const normalized = values.map((value) => value.trim().toLowerCase());
      const seen = new Set<string>();

      normalized.forEach((email, index) => {
        if (seen.has(email)) {
          ctx.addIssue({
            code: z.ZodIssueCode.custom,
            path: [index],
            message: 'Each recipient must be unique',
          });
        }

        seen.add(email);
      });
    }),
  throttle_minutes: z.coerce.number().int().min(1, 'Throttle must be at least 1 minute').max(1440, 'Throttle cannot exceed 1440 minutes'),
}));

const buildInitialValues = (data: ProxyAlertSettings | null) => {
  const recipients = data?.recipients?.length
    ? [...data.recipients]
    : [''];

  return {
    recipients,
    throttle_minutes: data?.throttle_minutes ?? 60,
  };
};

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialData),
});

const { fields, push, remove } = useFieldArray<string>('recipients');

watch(() => props.initialData, (data) => {
  resetForm({ values: buildInitialValues(data) });
});

const addRecipient = () => {
  if (fields.value.length >= 10) {
    return;
  }

  push('');
};

const removeRecipient = (index: number) => {
  if (fields.value.length <= 1) {
    return;
  }

  remove(index);
};

const onSubmit = handleSubmit((values) => {
  const payload: UpdateProxyAlertSettingsPayload = {
    recipients: values.recipients.map((email) => email.trim()),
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
        <div
          v-for="(field, index) in fields"
          :key="field.key"
          class="proxy-alerts-form__recipient-row"
        >
          <FormField v-slot="{ componentField }" :name="`recipients[${index}]`">
            <FormItem class="proxy-alerts-form__recipient-field">
              <FormLabel>{{ index === 0 ? 'Recipient' : `Additional recipient ${index}` }}</FormLabel>
              <FormControl>
                <Input
                  type="email"
                  autocomplete="off"
                  :placeholder="index === 0 ? 'ops@example.com' : 'another-ops@example.com'"
                  v-bind="componentField"
                />
              </FormControl>
              <FormMessage />
            </FormItem>
          </FormField>
          <Button
            v-if="index > 0"
            type="button"
            variant="secondary-outline"
            class="proxy-alerts-form__remove"
            @click="removeRecipient(index)"
          >
            Remove
          </Button>
        </div>

        <Button
          type="button"
          variant="secondary-outline"
          class="proxy-alerts-form__add"
          :disabled="fields.length >= 10"
          @click="addRecipient"
        >
          Add recipient
        </Button>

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

.proxy-alerts-form__recipient-row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: calc(var(--spacing) * 2);
}

.proxy-alerts-form__recipient-field {
  flex: 1 1 16rem;
}

.proxy-alerts-form__add {
  align-self: flex-start;
  width: fit-content;
}

.proxy-alerts-form__remove {
  margin-bottom: calc(var(--spacing) * 0.5);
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