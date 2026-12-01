<script setup lang="ts">
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { isEmail } from 'validator';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
  FormControl,
  FormField,
  FormItem,
  FormLabel,
  FormMessage
} from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import t from '@/lib/translations';
import type { AuthForgotPasswordPayload } from '@/types';

const props = withDefaults(defineProps<{
  successMessage?: string | null;
  errorMessage?: string | null;
  isSubmitting?: boolean;
}>(), {
  successMessage: null,
  errorMessage: null,
  isSubmitting: false,
});

const emit = defineEmits<{
  (e: 'submit', payload: AuthForgotPasswordPayload): void,
}>();

const formSchema = toTypedSchema(z.object({
  email: z.string()
    .min(1, t('Field required'))
    .refine(value => isEmail(value), { message: t('Invalid email') })
    .default(''),
}));

const { handleSubmit } = useForm({
  validationSchema: formSchema,
});

const onSubmit = handleSubmit(async (values: AuthForgotPasswordPayload) => {
  emit('submit', values);
});
</script>

<template>
  <form class="forgot-password-form" @submit.prevent="onSubmit">
    <div class="forgot-password-form__grid">
      <FormField v-slot="{ componentField }" name="email">
        <FormItem class="forgot-password-form__field">
          <FormLabel>Email</FormLabel>
          <FormControl>
            <Input type="email" v-bind="componentField" />
          </FormControl>
          <FormMessage />
        </FormItem>
      </FormField>
      <div class="forgot-password-form__actions">
        <Button type="submit" :disabled="props.isSubmitting" class="forgot-password-form__submit">
          <Spinner v-if="props.isSubmitting" />
          Send Link
        </Button>
      </div>
    </div>
    <div class="forgot-password-form__footer">
      <router-link to="/auth/login" tabindex="-1" class="forgot-password-form__link">Back to sign in</router-link>
    </div>
    <div v-if="props.successMessage" class="forgot-password-form__message">{{ t(props.successMessage) }}</div>
    <div v-else-if="props.errorMessage" class="forgot-password-form__message forgot-password-form__message--error">{{ t(props.errorMessage) }}</div>
  </form>
</template>

<style scoped>
.forgot-password-form__grid {
  display: grid;
  margin-bottom: calc(var(--spacing) * 4);
}

.forgot-password-form__field {
  margin-bottom: calc(var(--spacing) * 6);
}

.forgot-password-form__actions {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.forgot-password-form__submit {
  width: 100%;
}

.forgot-password-form__footer {
  display: flex;
  justify-content: space-between;
  margin-top: calc(var(--spacing) * 4);
  text-align: center;
  font-size: var(--text-sm);
}

.forgot-password-form__link {
  text-decoration: underline;
  text-underline-offset: var(--spacing);
  color: var(--primary);
}

.forgot-password-form__message {
  margin-top: calc(var(--spacing) * 4);
  font-size: var(--text-sm);
  text-align: center;
}

.forgot-password-form__message--error {
  color: var(--destructive);
}
</style>
