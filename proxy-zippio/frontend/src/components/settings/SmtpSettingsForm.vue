<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input, InputPasswordToggle, InputRoot } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import t from '@/lib/translations';
import type { SmtpSettings, SmtpSettingsFormSubmit, UpdateSmtpSettingsPayload } from '@/types/smtp-settings.types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
  initialData?: SmtpSettings | null;
}>(), {
  errorMessage: null,
  isSubmitting: false,
  initialData: null,
});

const emit = defineEmits<{
  (e: 'submit', value: SmtpSettingsFormSubmit): void;
}>();

const showPassword = ref(false);
const storedPassword = computed(() => props.initialData?.password ?? '');

const formSchema = toTypedSchema(z.object({
  host: z.string().optional(),
  port: z.coerce.number().int().min(1).max(65535).optional().or(z.literal('')),
  username: z.string().optional(),
  password: z.string().optional(),
  from_address: z.string().optional(),
  from_name: z.string().optional(),
}));

const buildInitialValues = (data: SmtpSettings | null) => ({
  host: data?.host ?? '',
  port: (data?.port ?? '') as number | '',
  username: data?.username ?? '',
  password: data?.password ?? '',
  from_address: data?.from_address ?? '',
  from_name: data?.from_name ?? '',
});

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialData),
});

watch(() => props.initialData, (data) => {
  showPassword.value = false;
  resetForm({ values: buildInitialValues(data) });
});

type NullableStringField = 'host' | 'username' | 'from_address' | 'from_name';

const optionalStringField = (
  value: string | undefined,
  stored: string | null | undefined,
  payload: UpdateSmtpSettingsPayload,
  key: NullableStringField,
) => {
  const trimmed = value?.trim() ?? '';
  const storedValue = stored ?? '';
  if (trimmed !== storedValue) {
    payload[key] = trimmed === '' ? null : trimmed;
  }
};

const onSubmit = handleSubmit(async (values) => {
  const payload: UpdateSmtpSettingsPayload = {};

  optionalStringField(values.host, props.initialData?.host, payload, 'host');
  optionalStringField(values.username, props.initialData?.username, payload, 'username');
  optionalStringField(values.from_address, props.initialData?.from_address, payload, 'from_address');
  optionalStringField(values.from_name, props.initialData?.from_name, payload, 'from_name');

  const portValue = values.port;
  const initialPort = props.initialData?.port ?? null;
  if (portValue === '' || portValue === undefined) {
    if (initialPort !== null) {
      payload.port = null;
    }
  } else if (portValue !== initialPort) {
    payload.port = portValue;
  }

  if (
    values.password
    && values.password !== storedPassword.value
  ) {
    payload.password = values.password;
  }

  emit('submit', { payload });
});
</script>

<template>
  <form @submit.prevent="onSubmit" class="smtp-settings-form">
    <Card>
      <CardHeader>
        <CardTitle>Mail transport</CardTitle>
      </CardHeader>
      <CardContent class="smtp-settings-form__section">
        <FormField v-slot="{ componentField }" name="host">
          <FormItem>
            <FormLabel>Host</FormLabel>
            <FormControl>
              <Input
                autocomplete="off"
                placeholder="smtp.example.com"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="port">
          <FormItem>
            <FormLabel>Port</FormLabel>
            <FormControl>
              <Input
                type="number"
                autocomplete="off"
                placeholder="465"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="username">
          <FormItem>
            <FormLabel>Username</FormLabel>
            <FormControl>
              <Input
                autocomplete="off"
                placeholder="SMTP username"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="password">
          <FormItem>
            <FormLabel>Password</FormLabel>
            <InputRoot>
              <FormControl>
                <Input
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="Enter SMTP password"
                  v-bind="componentField"
                />
                <InputPasswordToggle v-model="showPassword" />
              </FormControl>
            </InputRoot>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Sender identity</CardTitle>
      </CardHeader>
      <CardContent class="smtp-settings-form__section">
        <FormField v-slot="{ componentField }" name="from_address">
          <FormItem>
            <FormLabel>From address</FormLabel>
            <FormControl>
              <Input
                type="email"
                autocomplete="off"
                placeholder="noreply@example.com"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="from_name">
          <FormItem>
            <FormLabel>From name</FormLabel>
            <FormControl>
              <Input
                autocomplete="off"
                placeholder="Application name"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <div v-if="errorMessage" class="smtp-settings-form__error">{{ t(errorMessage) }}</div>

    <Button type="submit" class="smtp-settings-form__submit" :disabled="isSubmitting">
      <Spinner v-if="isSubmitting" class="smtp-settings-form__spinner" />
      <span v-else>Save settings</span>
    </Button>
  </form>
</template>

<style scoped>
.smtp-settings-form {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  max-width: 40rem;
}

.smtp-settings-form__section {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.smtp-settings-form__error {
  color: var(--destructive);
}

.smtp-settings-form__spinner {
  width: 1rem;
  height: 1rem;
}

.smtp-settings-form__submit {
  align-self: flex-start;
  width: fit-content;
}
</style>
