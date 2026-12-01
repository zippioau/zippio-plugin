<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
  FormControl,
  FormField,
  FormItem,
  FormMessage
} from '@/components/ui/form';
import { Input, InputPasswordToggle, InputRoot } from '@/components/ui/input';
import t from '@/lib/translations';
import type { AuthLoginPayload } from '@/types';

const props = withDefaults(defineProps<{
  errorMessage?: string | null;
  isSubmitting?: boolean;
}>(), {
  errorMessage: null,
  isSubmitting: false,
});

const emit = defineEmits<{
  (e: 'submit', payload: AuthLoginPayload): void,
}>();

const showPassword = ref<boolean>(false);

const formSchema = toTypedSchema(z.object({
  login: z.string({ message: t('Enter login or email') }).min(1, { message: t('Enter login or email') }),
  password: z.string({ message: t('Enter password') }).min(1, { message: t('Enter password') }),
}));

const { handleSubmit } = useForm({
  validationSchema: formSchema,
});

const onSubmit = handleSubmit(async (values: AuthLoginPayload) => {
  emit('submit', values);
});
</script>

<template>
  <form class="login-form" @submit.prevent="onSubmit">
    <FormField v-slot="{ componentField }" name="login">
      <FormItem class="login-form__field">
        <FormControl>
          <Input type="text" v-bind="componentField" placeholder="Email" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField v-slot="{ componentField }" name="password">
      <FormItem class="login-form__field login-form__field--password">
        <InputRoot>
          <FormControl>
            <Input :type="showPassword ? 'text' : 'password'" v-bind="componentField" placeholder="Password" />
            <InputPasswordToggle v-model="showPassword" />
          </FormControl>
        </InputRoot>
        <FormMessage />
      </FormItem>
    </FormField>

    <Button type="submit" :disabled="props.isSubmitting">
      <Spinner v-if="props.isSubmitting" />
      Sign In
    </Button>

    <div class="login-form__error">{{ t(props.errorMessage) }}</div>
  </form>
</template>

<style scoped>
.login-form {
  display: grid;
  gap: calc(var(--spacing) * 4)
}

.login-form__error {
  font-size: var(--text-sm);
  text-align: center;
  color: var(--destructive);
}
</style>
