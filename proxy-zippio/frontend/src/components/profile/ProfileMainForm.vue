<script setup lang="ts">
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { isEmail } from 'validator';
import { Button } from '@/components/ui/button';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Spinner } from '@/components/ui/spinner';
import { Input } from '@/components/ui/input';
import t from '@/lib/translations';
import type { UpdateProfilePayload } from '@/types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
  initialData?: Partial<UpdateProfilePayload>;
}>(), {
  errorMessage: null,
  isSubmitting: false,
  initialData: () => ({
    lastname: '',
    firstname: '',
    email: '',
  }),
});

const emit = defineEmits<{
  (e: 'submit', payload: UpdateProfilePayload): void;
  (e: 'cancel'): void;
}>();

const createFormSchema = (): z.ZodSchema => {
  return z.object({
    lastname: z.string({ message: t('Field required') }).min(1, { message: t('Field required') }),
    firstname: z.string({ message: t('Field required') }).min(1, { message: t('Field required') }),
    email: z.string().min(1, t('Field required')).refine(value => isEmail(value), { message: t('Invalid email') }),
  });
};

const formSchema = toTypedSchema(createFormSchema());

const { handleSubmit } = useForm({
  validationSchema: formSchema,
  initialValues: props.initialData,
});

const onSubmit = handleSubmit(async (values: any) => {
  const payload: UpdateProfilePayload = {
    lastname: values.lastname,
    firstname: values.firstname,
    email: values.email,
  };

  emit('submit', payload);
});
</script>

<template>
  <form @submit.prevent="onSubmit" class="profile-main-form">
    <FormField v-slot="{ componentField }" name="lastname">
      <FormItem>
        <FormLabel>Last name</FormLabel>
        <FormControl>
          <Input type="text" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField v-slot="{ componentField }" name="firstname">
      <FormItem>
        <FormLabel>First name</FormLabel>
        <FormControl>
          <Input type="text" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField v-slot="{ componentField }" name="email">
      <FormItem>
        <FormLabel>Email</FormLabel>
        <FormControl>
          <Input type="email" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <Button type="submit" class="profile-main-form__submit" :disabled="props.isSubmitting">
      <Spinner v-if="props.isSubmitting" />
      Update
    </Button>

    <div v-if="props.errorMessage" class="profile-main-form__error">{{ t(props.errorMessage) }}</div>
  </form>
</template>

<style scoped>
.profile-main-form {
  display: grid;
  gap: calc(var(--spacing) * 4);
  max-width: 17rem;
}

.profile-main-form__submit {
  width: fit-content;
  justify-self: start;
}

.profile-main-form__error {
  font-size: var(--text-sm);
  text-align: center;
  color: var(--destructive);
}
</style>
