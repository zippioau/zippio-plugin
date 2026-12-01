<script setup lang="ts">
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Spinner } from '@/components/ui/spinner';
import { Input } from '@/components/ui/input';
import t from '@/lib/translations';
import type { UpdatePasswordPayload } from '@/types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
}>(), {
  errorMessage: null,
  isSubmitting: false,
});

const emit = defineEmits<{
  (e: 'submit', payload: UpdatePasswordPayload): void;
  (e: 'cancel'): void;
}>();

const createFormSchema = (): z.ZodSchema => {
  return z
    .object({
      current_password: z.string({ message: t('Field required') }).min(1, { message: t('Field required') }),
      password: z.string({ message: t('Field required') }).min(8, { message: t('Minimum 8 characters') }),
      password_confirmation: z.string({ message: t('Field required') }).min(1, { message: t('Field required') }),
    })
    .refine(data => data.password === data.password_confirmation, {
      message: t('Passwords do not match'),
      path: ['password_confirmation'],
    });
};

const formSchema = toTypedSchema(createFormSchema());

const { handleSubmit, resetForm } = useForm({
  validationSchema: formSchema,
  initialValues: {
    current_password: '',
    password: '',
    password_confirmation: '',
  },
});

const onSubmit = handleSubmit(async (values: any) => {
  const payload: UpdatePasswordPayload = {
    current_password: values.current_password,
    password: values.password,
    password_confirmation: values.password_confirmation,
  };

  emit('submit', payload);
  resetForm();
});
</script>

<template>
  <form @submit.prevent="onSubmit" class="profile-security-form">
    <FormField v-slot="{ componentField }" name="current_password">
      <FormItem>
        <FormLabel>Current password</FormLabel>
        <FormControl>
          <Input type="password" autocomplete="current-password" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField v-slot="{ componentField }" name="password">
      <FormItem>
        <FormLabel>New password</FormLabel>
        <FormControl>
          <Input type="password" autocomplete="new-password" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField v-slot="{ componentField }" name="password_confirmation">
      <FormItem>
        <FormLabel>Confirm password</FormLabel>
        <FormControl>
          <Input type="password" autocomplete="new-password" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <Button type="submit" class="profile-security-form__submit" :disabled="props.isSubmitting">
      <Spinner v-if="props.isSubmitting" />
      Change password
    </Button>

    <div v-if="props.errorMessage" class="profile-security-form__error">{{ t(props.errorMessage) }}</div>
  </form>
</template>

<style scoped>
.profile-security-form {
  display: grid;
  gap: calc(var(--spacing) * 4);
  max-width: 17rem;
}

.profile-security-form__submit {
  width: fit-content;
  justify-self: start;
}

.profile-security-form__error {
  font-size: var(--text-sm);
  text-align: center;
  color: var(--destructive);
}
</style>
