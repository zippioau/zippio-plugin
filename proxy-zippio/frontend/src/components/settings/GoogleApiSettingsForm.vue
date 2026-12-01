<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Label } from '@/components/ui/label';
import { Input, InputPasswordToggle, InputRoot } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/formatters';
import t from '@/lib/translations';
import type { GoogleApiSettings, GoogleApiSettingsFormSubmit } from '@/types/google-api-settings.types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
  initialData?: GoogleApiSettings | null;
}>(), {
  errorMessage: null,
  isSubmitting: false,
  initialData: null,
});

const emit = defineEmits<{
  (e: 'submit', value: GoogleApiSettingsFormSubmit): void;
}>();

const showGoogleApiKey = ref(false);
const pendingCredentialsFile = ref<File | null>(null);
const credentialsFileInputKey = ref(0);

const storedGoogleApiKey = computed(() => props.initialData?.google_api_key ?? '');
const hasBillingCredentials = computed(() => props.initialData?.has_billing_credentials ?? false);

const formSchema = toTypedSchema(z.object({
  google_api_key: z.string().optional(),
  places_enabled: z.boolean(),
  min_balance_threshold: z.union([z.string(), z.number()]).optional(),
  balance_notification_email: z.union([z.string().email(), z.literal('')]).optional(),
  balance_notifications_enabled: z.boolean(),
}));

const buildInitialValues = (data: GoogleApiSettings | null) => ({
  google_api_key: data?.google_api_key ?? '',
  places_enabled: data?.places_enabled ?? true,
  min_balance_threshold: data?.min_balance_threshold != null ? String(data.min_balance_threshold) : '',
  balance_notification_email: data?.balance_notification_email ?? '',
  balance_notifications_enabled: data?.balance_notifications_enabled ?? false,
});

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialData),
});

watch(() => props.initialData, (data) => {
  showGoogleApiKey.value = false;
  pendingCredentialsFile.value = null;
  credentialsFileInputKey.value += 1;
  resetForm({ values: buildInitialValues(data) });
});

const credentialsFileLabel = computed(() => {
  if (pendingCredentialsFile.value) {
    return pendingCredentialsFile.value.name;
  }

  if (hasBillingCredentials.value) {
    return 'Replace credentials.json';
  }

  return 'Choose credentials.json';
});

const onCredentialsFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];

  pendingCredentialsFile.value = file ?? null;
};

const onSubmit = handleSubmit(async (values) => {
  const payload: GoogleApiSettingsFormSubmit['payload'] = {
    places_enabled: values.places_enabled,
    balance_notifications_enabled: values.balance_notifications_enabled,
  };

  if (
    values.google_api_key
    && values.google_api_key !== storedGoogleApiKey.value
  ) {
    payload.google_api_key = values.google_api_key;
  }

  const thresholdRaw = values.min_balance_threshold;
  if (thresholdRaw === '' || thresholdRaw === undefined) {
    payload.min_balance_threshold = null;
  } else {
    payload.min_balance_threshold = Number(thresholdRaw);
  }

  const email = values.balance_notification_email?.trim() ?? '';
  payload.balance_notification_email = email === '' ? null : email;

  emit('submit', {
    payload,
    billingCredentialsFile: pendingCredentialsFile.value,
  });
});

const lastBalanceSummary = computed(() => {
  const data = props.initialData;

  if (!data || data.last_known_balance == null) {
    return null;
  }

  const checkedAt = data.last_balance_checked_at
    ? formatDate(data.last_balance_checked_at)
    : null;

  return checkedAt
    ? `Last checked balance: $${data.last_known_balance.toFixed(2)} (${checkedAt})`
    : `Last checked balance: $${data.last_known_balance.toFixed(2)}`;
});
</script>

<template>
  <form @submit.prevent="onSubmit" class="google-api-settings-form">
    <Card>
      <CardContent class="google-api-settings-form__section">
        <FormField v-slot="{ componentField }" name="places_enabled">
          <FormItem class="google-api-settings-form__checkbox-row">
            <FormControl>
              <Checkbox v-bind="componentField" />
            </FormControl>
            <FormLabel>Enable Google Places</FormLabel>
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>API Credentials</CardTitle>
      </CardHeader>
      <CardContent class="google-api-settings-form__section">
        <FormField v-slot="{ componentField }" name="google_api_key">
          <FormItem>
            <FormLabel>Google API key</FormLabel>
            <InputRoot>
              <FormControl>
                <Input
                  :type="showGoogleApiKey ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="Enter API key"
                  v-bind="componentField"
                />
                <InputPasswordToggle v-model="showGoogleApiKey" />
              </FormControl>
            </InputRoot>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormItem>
          <Label>Billing credentials (credentials.json)</Label>
          <InputRoot>
            <label
              class="google-api-settings-form__file-field"
              :class="{ 'google-api-settings-form__file-field--disabled': isSubmitting }"
            >
              <span
                class="google-api-settings-form__file-field-text"
                :class="{ 'google-api-settings-form__file-field-text--selected': pendingCredentialsFile }"
              >
                {{ credentialsFileLabel }}
              </span>
              <input
                :key="credentialsFileInputKey"
                type="file"
                accept="application/json,.json"
                class="google-api-settings-form__file-input"
                :disabled="isSubmitting"
                @change="onCredentialsFileChange"
              />
            </label>
          </InputRoot>
          <div v-if="pendingCredentialsFile" class="google-api-settings-form__hint">
            Selected file will be uploaded when you save settings.
          </div>
          <div v-else-if="hasBillingCredentials" class="google-api-settings-form__hint">Billing credentials are configured.</div>
          <div v-if="initialData?.billing_account_name" class="google-api-settings-form__hint">Billing account: {{ initialData.billing_account_name }}</div>
        </FormItem>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Balance notifications</CardTitle>
      </CardHeader>
      <CardContent class="google-api-settings-form__section">
        <FormField v-slot="{ componentField }" name="balance_notifications_enabled">
          <FormItem class="google-api-settings-form__checkbox-row">
            <FormControl>
              <Checkbox v-bind="componentField" />
            </FormControl>
            <FormLabel>Enable balance email notifications</FormLabel>
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="min_balance_threshold">
          <FormItem>
            <FormLabel>Minimum balance threshold (USD)</FormLabel>
            <FormControl>
              <Input
                type="number"
                min="0"
                step="0.01"
                placeholder="e.g. 50.00"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="balance_notification_email">
          <FormItem>
            <FormLabel>Notification email</FormLabel>
            <FormControl>
              <Input
                type="email"
                autocomplete="email"
                placeholder="billing-alerts@example.com"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <div v-if="lastBalanceSummary" class="google-api-settings-form__hint">{{ lastBalanceSummary }}</div>
      </CardContent>
    </Card>

    <div v-if="errorMessage" class="google-api-settings-form__error">{{ t(errorMessage) }}</div>

    <Button type="submit" class="google-api-settings-form__submit" :disabled="isSubmitting">
      <Spinner v-if="isSubmitting" class="google-api-settings-form__spinner" />
      <span v-else>Save settings</span>
    </Button>
  </form>
</template>

<style scoped>
.google-api-settings-form {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  max-width: 40rem;
}

.google-api-settings-form__section {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.google-api-settings-form__checkbox-row {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: calc(var(--spacing) * 2);
}

.google-api-settings-form__file-field {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
  min-width: 0;
  height: calc(var(--input-height));
  padding-inline: calc(var(--spacing) * 2);
  padding-right: calc(var(--spacing) * 8);
  border: 1px solid var(--input-border);
  border-radius: var(--input-radius);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  background-color: var(--input);
  color: var(--input-foreground);
  cursor: pointer;
  transition-property: color, border-color, box-shadow;
}

.google-api-settings-form__file-field:focus-within {
  border-color: var(--primary);
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--primary) 50%, transparent);
}

.google-api-settings-form__file-field--disabled {
  pointer-events: none;
  cursor: not-allowed;
  opacity: 0.5;
}

.google-api-settings-form__file-field-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--muted-foreground);
}

.google-api-settings-form__file-field-text--selected {
  color: var(--input-foreground);
}

.google-api-settings-form__file-input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 0;
  opacity: 0;
  cursor: pointer;
}

.google-api-settings-form__hint {
  font-size: 0.875rem;
  color: var(--muted-foreground);
}

.google-api-settings-form__error {
  color: var(--destructive);
}

.google-api-settings-form__spinner {
  width: 1rem;
  height: 1rem;
}

.google-api-settings-form__submit {
  align-self: flex-start;
  width: fit-content;
}
</style>
