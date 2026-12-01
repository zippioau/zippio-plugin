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
import t from '@/lib/translations';
import type { ServiceM8Settings, ServiceM8SettingsFormSubmit } from '@/types/servicem8-settings.types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
  initialData?: ServiceM8Settings | null;
}>(), {
  errorMessage: null,
  isSubmitting: false,
  initialData: null,
});

const emit = defineEmits<{
  (e: 'submit', value: ServiceM8SettingsFormSubmit): void;
}>();

const showClientSecret = ref(false);

const storedClientId = computed(() => props.initialData?.client_id ?? '');
const storedClientSecret = computed(() => props.initialData?.client_secret ?? '');
const redirectUri = computed(() => props.initialData?.redirect_uri ?? '');

const formSchema = toTypedSchema(z.object({
  client_id: z.string().optional(),
  client_secret: z.string().optional(),
  oauth_enabled: z.boolean(),
}));

const buildInitialValues = (data: ServiceM8Settings | null) => ({
  client_id: data?.client_id ?? '',
  client_secret: data?.client_secret ?? '',
  oauth_enabled: data?.oauth_enabled ?? false,
});

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialData),
});

watch(() => props.initialData, (data) => {
  showClientSecret.value = false;
  resetForm({ values: buildInitialValues(data) });
});

const onSubmit = handleSubmit(async (values) => {
  const payload: ServiceM8SettingsFormSubmit['payload'] = {
    oauth_enabled: values.oauth_enabled,
  };

  const clientId = values.client_id?.trim() ?? '';
  if (clientId !== storedClientId.value) {
    payload.client_id = clientId === '' ? null : clientId;
  }

  if (
    values.client_secret
    && values.client_secret !== storedClientSecret.value
  ) {
    payload.client_secret = values.client_secret;
  }

  emit('submit', { payload });
});
</script>

<template>
  <form @submit.prevent="onSubmit" class="servicem8-settings-form">
    <Card>
      <CardContent class="servicem8-settings-form__section">
        <FormField v-slot="{ componentField }" name="oauth_enabled">
          <FormItem class="servicem8-settings-form__checkbox-row">
            <FormControl>
              <Checkbox v-bind="componentField" />
            </FormControl>
            <FormLabel>Enable ServiceM8 OAuth</FormLabel>
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>OAuth credentials</CardTitle>
      </CardHeader>
      <CardContent class="servicem8-settings-form__section">
        <FormField v-slot="{ componentField }" name="client_id">
          <FormItem>
            <FormLabel>Client ID</FormLabel>
            <FormControl>
              <Input
                autocomplete="off"
                placeholder="ServiceM8 app ID"
                v-bind="componentField"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="client_secret">
          <FormItem>
            <FormLabel>Client secret</FormLabel>
            <InputRoot>
              <FormControl>
                <Input
                  :type="showClientSecret ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="Enter client secret"
                  v-bind="componentField"
                />
                <InputPasswordToggle v-model="showClientSecret" />
              </FormControl>
            </InputRoot>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormItem>
          <Label>Redirect URI</Label>
          <Input
            :model-value="redirectUri"
            readonly
            tabindex="-1"
          />
          <div class="servicem8-settings-form__hint">Use this URL in your ServiceM8 OAuth app settings.</div>
        </FormItem>
      </CardContent>
    </Card>

    <div v-if="errorMessage" class="servicem8-settings-form__error">{{ t(errorMessage) }}</div>

    <Button type="submit" class="servicem8-settings-form__submit" :disabled="isSubmitting">
      <Spinner v-if="isSubmitting" class="servicem8-settings-form__spinner" />
      <span v-else>Save settings</span>
    </Button>
  </form>
</template>

<style scoped>
.servicem8-settings-form {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  max-width: 40rem;
}

.servicem8-settings-form__section {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.servicem8-settings-form__checkbox-row {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: calc(var(--spacing) * 2);
}

.servicem8-settings-form__hint {
  font-size: 0.875rem;
  color: var(--muted-foreground);
}

.servicem8-settings-form__error {
  color: var(--destructive);
}

.servicem8-settings-form__spinner {
  width: 1rem;
  height: 1rem;
}

.servicem8-settings-form__submit {
  align-self: flex-start;
  width: fit-content;
}
</style>
