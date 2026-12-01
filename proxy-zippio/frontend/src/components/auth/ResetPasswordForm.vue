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
  FormLabel,
  FormMessage
} from '@/components/ui/form';
//import IconEye from '@/components/icons/IconEye.vue';
//import IconEyeOff from '@/components/icons/IconEyeOff.vue';
import { Input } from '@/components/ui/input';
import t from '@/lib/translations';
import type { AuthResetPasswordPayload } from '@/types';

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
  (e: 'submit', payload: AuthResetPasswordPayload): void,
}>();

const showPassword = ref<boolean>(false);
const showPasswordConfirmation = ref<boolean>(false);

const formSchema = toTypedSchema(z.object({
  password: z.string({ message: t('Field required') })
    .min(1, { message: t('Field required') })
    .min(8, { message: t('Minimum 8 characters') })
    .default(''),
  password_confirmation: z.string({ message: t('Field required') })
    .min(1, { message: t('Field required') })
    .default(''),
}).refine((data) => data.password === data.password_confirmation, { message: t('Password mismatch'), path: ['password_confirmation'] }));

const { handleSubmit } = useForm({
  validationSchema: formSchema,
});

const onSubmit = handleSubmit(async (values: AuthResetPasswordPayload) => {
  emit('submit', values);
});
</script>

<template>
  <form class="reset-password-form" @submit.prevent="onSubmit">
    <div class="reset-password-form__grid">
      <FormField v-slot="{ componentField }" name="password">
        <FormItem class="reset-password-form__field">
          <FormLabel>New password</FormLabel>
          <FormControl>
            <div class="reset-password-form__password-wrap">
              <Input :type="showPassword ? 'text' : 'password'" v-bind="componentField" />
              <span @click="showPassword = !showPassword" class="reset-password-form__toggle">
                <IconEye v-if="!showPassword" class="reset-password-form__icon" />
                <IconEyeOff v-else class="reset-password-form__icon" />
              </span>
            </div>
          </FormControl>
          <FormMessage />
        </FormItem>
      </FormField>
      <FormField v-slot="{ componentField }" name="password_confirmation">
      <FormItem class="reset-password-form__field">
          <FormLabel>Confirm password</FormLabel>
          <FormControl>
            <div class="reset-password-form__password-wrap">
              <Input :type="showPasswordConfirmation ? 'text' : 'password'" v-bind="componentField" />
              <span @click="showPasswordConfirmation = !showPasswordConfirmation" class="reset-password-form__toggle">
                <IconEye v-if="!showPasswordConfirmation" class="reset-password-form__icon" />
                <IconEyeOff v-else class="reset-password-form__icon" />
              </span>
            </div>
          </FormControl>
          <FormMessage />
        </FormItem>
      </FormField>
      <div class="reset-password-form__actions">
        <Button type="submit" :disabled="props.isSubmitting" class="reset-password-form__submit">
          <Spinner v-if="props.isSubmitting" />
          Change Password
        </Button>
      </div>
    </div>
    <div v-if="props.successMessage" class="reset-password-form__message reset-password-form__message--success">{{ t(props.successMessage) }}</div>
    <div v-else-if="props.errorMessage" class="reset-password-form__message reset-password-form__message--error">{{ t(props.errorMessage) }}</div>
  </form>
</template>

<style scoped>
.reset-password-form__grid {
  display: grid;
}

.reset-password-form__field {
  margin-bottom: calc(var(--spacing) * 6);
}

.reset-password-form__password-wrap {
  position: relative;
}

.reset-password-form__toggle {
  position: absolute;
  right: calc(var(--spacing) * 5);
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
}

.reset-password-form__icon {
  width: 1.0625rem;
  height: 1.0625rem;
  opacity: 0.5;
}

.reset-password-form__actions {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 3);
}

.reset-password-form__submit {
  width: 100%;
}

.reset-password-form__message {
  margin-top: calc(var(--spacing) * 4);
  font-size: var(--text-sm);
  text-align: center;
}

.reset-password-form__message--success {
  color: var(--primary);
}

.reset-password-form__message--error {
  color: var(--destructive);
}
</style>
