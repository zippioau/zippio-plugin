<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input, InputPasswordToggle, InputRoot } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import ziaSettingsService from '@/services/zia-settings.service';
import { useRootStore } from '@/stores/root';
import type {
  TestZiaLlmPayload,
  UpdateZiaSettingsPayload,
  ZiaServiceM8Connection,
  ZiaSettings,
  ZiaSettingsFormSubmit,
} from '@/types/zia-settings.types';
import {
  ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES,
  ZIA_LLM_API_FORMAT_OPTIONS,
} from '@/types/zia-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const props = withDefaults(defineProps<{
  initialSettings?: ZiaSettings | null;
  initialServiceM8?: ZiaServiceM8Connection | null;
  errorMessage?: string | null;
  isSubmitting?: boolean;
}>(), {
  initialSettings: null,
  initialServiceM8: null,
  errorMessage: null,
  isSubmitting: false,
});

const emit = defineEmits<{
  (e: 'submit', value: ZiaSettingsFormSubmit): void;
  (e: 'servicem8-updated'): void;
}>();

const rootStore = useRootStore();

const showLlmApiKey = ref(false);
const llmTestBusy = ref(false);
const serviceM8 = ref<ZiaServiceM8Connection | null>(props.initialServiceM8);
const serviceM8Busy = ref(false);
const serviceM8Error = ref<string | null>(null);

const linesToList = (value: string) => value
  .split('\n')
  .map((line) => line.trim())
  .filter((line) => line.length > 0);

const listToLines = (value: string[] | undefined) => (value ?? []).join('\n');

const optionalPriceFormValue = (value: number | string | null | undefined): number | '' => {
  if (value === null || value === undefined || value === '') {
    return '';
  }

  return typeof value === 'number' ? value : Number(value);
};

const httpOrHttpsUrlSchema = z.string().url().refine((value) => {
  try {
    const protocol = new URL(value).protocol;
    return protocol === 'http:' || protocol === 'https:';
  } catch {
    return false;
  }
}, { message: 'URL must use http or https' });

const optionalHttpOrHttpsUrlSchema = z.union([
  z.literal(''),
  httpOrHttpsUrlSchema,
]);

const llmApiFormatSchema = z.enum([
  ZIA_LLM_API_FORMAT_OPTIONS[0].value,
  ZIA_LLM_API_FORMAT_OPTIONS[1].value,
]);

const llmFieldsSchema = z.object({
  llm_api_key: z.string().optional(),
  llm_api_format: llmApiFormatSchema,
  llm_api_url: httpOrHttpsUrlSchema,
  llm_model_id: z.string().min(1),
});

const formSchema = toTypedSchema(z.object({
  llm_api_key: z.string().optional(),
  llm_api_format: llmApiFormatSchema,
  llm_api_url: httpOrHttpsUrlSchema,
  llm_model_id: z.string().min(1),
  website_daily_cap: z.coerce.number().int().min(1),
  plugin_setup_daily_cap: z.coerce.number().int().min(1),
  plugin_post_setup_daily_cap: z.coerce.number().int().min(1),
  support_email: z.string().email(),
  install_email: z.string().email(),
  install_checkout_url: optionalHttpOrHttpsUrlSchema,
  websites_seo_url: optionalHttpOrHttpsUrlSchema,
  contact_url: optionalHttpOrHttpsUrlSchema,
  waitlist_email: z.string().email(),
  website_quote_recipients: z.string(),
  marketing_cors_origins: z.string(),
  price_currency: z.union([z.literal(''), z.string().length(3)]),
  price_subscription_monthly: z.union([z.literal(''), z.coerce.number().min(0)]),
  price_subscription_yearly: z.union([z.literal(''), z.coerce.number().min(0)]),
  price_wordpress_tune_up: z.union([z.literal(''), z.coerce.number().min(0)]),
  price_professional_install: z.union([z.literal(''), z.coerce.number().min(0)]),
  price_website_quote_from: z.union([z.literal(''), z.coerce.number().min(0)]),
}));

const storedLlmApiKey = computed(() => props.initialSettings?.llm_api_key ?? '');

const buildInitialValues = (data: ZiaSettings | null) => ({
  llm_api_key: data?.llm_api_key ?? '',
  llm_api_format: data?.llm_api_format ?? ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES,
  llm_api_url: data?.llm_api_url ?? '',
  llm_model_id: data?.llm_model_id ?? '',
  website_daily_cap: data?.website_daily_cap ?? 20,
  plugin_setup_daily_cap: data?.plugin_setup_daily_cap ?? 30,
  plugin_post_setup_daily_cap: data?.plugin_post_setup_daily_cap ?? 5,
  support_email: data?.support_email ?? '',
  install_email: data?.install_email ?? '',
  install_checkout_url: data?.install_checkout_url ?? '',
  websites_seo_url: data?.websites_seo_url ?? '',
  contact_url: data?.contact_url ?? '',
  waitlist_email: data?.waitlist_email ?? '',
  website_quote_recipients: listToLines(data?.website_quote_recipients),
  marketing_cors_origins: listToLines(data?.marketing_cors_origins),
  price_currency: data?.price_currency ?? '',
  price_subscription_monthly: optionalPriceFormValue(data?.price_subscription_monthly),
  price_subscription_yearly: optionalPriceFormValue(data?.price_subscription_yearly),
  price_wordpress_tune_up: optionalPriceFormValue(data?.price_wordpress_tune_up),
  price_professional_install: optionalPriceFormValue(data?.price_professional_install),
  price_website_quote_from: optionalPriceFormValue(data?.price_website_quote_from),
});

const { handleSubmit, resetForm, values: formValues, setFieldValue } = useForm({
  validationSchema: formSchema,
  initialValues: buildInitialValues(props.initialSettings),
});

const defaultApiUrlForFormat = (format: string) => (
  ZIA_LLM_API_FORMAT_OPTIONS.find((option) => option.value === format)?.defaultApiUrl ?? ''
);

watch(() => formValues.llm_api_format, (format, previousFormat) => {
  if (!format || format === previousFormat) {
    return;
  }

  const previousDefault = previousFormat ? defaultApiUrlForFormat(previousFormat) : '';
  const currentUrl = formValues.llm_api_url ?? '';
  if (currentUrl === '' || currentUrl === previousDefault) {
    setFieldValue('llm_api_url', defaultApiUrlForFormat(format));
  }
});

watch(() => props.initialSettings, (data) => {
  showLlmApiKey.value = false;
  resetForm({ values: buildInitialValues(data) });
});

watch(() => props.initialServiceM8, (value) => {
  serviceM8.value = value;
});

const onSubmit = handleSubmit((values) => {
  const payload: UpdateZiaSettingsPayload = {
    llm_api_format: values.llm_api_format,
    llm_api_url: values.llm_api_url,
    llm_model_id: values.llm_model_id,
    website_daily_cap: values.website_daily_cap,
    plugin_setup_daily_cap: values.plugin_setup_daily_cap,
    plugin_post_setup_daily_cap: values.plugin_post_setup_daily_cap,
    support_email: values.support_email,
    install_email: values.install_email,
    install_checkout_url: values.install_checkout_url === '' ? null : values.install_checkout_url,
    websites_seo_url: values.websites_seo_url === '' ? null : values.websites_seo_url,
    contact_url: values.contact_url === '' ? null : values.contact_url,
    waitlist_email: values.waitlist_email,
    website_quote_recipients: linesToList(values.website_quote_recipients),
    marketing_cors_origins: linesToList(values.marketing_cors_origins),
    price_currency: values.price_currency === '' ? null : values.price_currency.toLowerCase(),
    price_subscription_monthly: values.price_subscription_monthly === ''
      ? null
      : values.price_subscription_monthly,
    price_subscription_yearly: values.price_subscription_yearly === ''
      ? null
      : values.price_subscription_yearly,
    price_wordpress_tune_up: values.price_wordpress_tune_up === '' ? null : values.price_wordpress_tune_up,
    price_professional_install: values.price_professional_install === '' ? null : values.price_professional_install,
    price_website_quote_from: values.price_website_quote_from === '' ? null : values.price_website_quote_from,
  };

  if (
    values.llm_api_key
    && values.llm_api_key !== storedLlmApiKey.value
  ) {
    payload.llm_api_key = values.llm_api_key;
  }

  emit('submit', { payload });
});

const connectServiceM8 = async () => {
  serviceM8Busy.value = true;
  serviceM8Error.value = null;
  try {
    const returnUrl = `${window.location.origin}/settings/zia`;
    const { authorize_url: authorizeUrl } = await ziaSettingsService.beginServiceM8Connect(returnUrl);
    window.location.assign(authorizeUrl);
  } catch (error) {
    serviceM8Error.value = getApiErrorMessage(error, 'Failed to start ServiceM8 connect');
    serviceM8Busy.value = false;
  }
};

const testLlmConnection = async () => {
  const parsed = llmFieldsSchema.safeParse({
    llm_api_key: formValues.llm_api_key,
    llm_api_format: formValues.llm_api_format,
    llm_api_url: formValues.llm_api_url,
    llm_model_id: formValues.llm_model_id,
  });

  if (!parsed.success) {
    rootStore.setNotify({ type: 'error', message: 'Fix the LLM fields before testing the connection.' });
    return;
  }

  const payload: TestZiaLlmPayload = {
    llm_api_format: parsed.data.llm_api_format,
    llm_api_url: parsed.data.llm_api_url,
    llm_model_id: parsed.data.llm_model_id,
  };

  if (
    parsed.data.llm_api_key
    && parsed.data.llm_api_key !== storedLlmApiKey.value
  ) {
    payload.llm_api_key = parsed.data.llm_api_key;
  }

  llmTestBusy.value = true;
  try {
    const response = await ziaSettingsService.testLlm(payload);
    if (!response.success) {
      rootStore.setNotify({
        type: 'error',
        message: response.message ?? 'LLM test failed',
      });
      return;
    }

    const preview = response.reply_preview
      ? ` Model replied: ${response.reply_preview}`
      : '';
    rootStore.setNotify({
      type: 'success',
      message: `LLM connection successful.${preview}`,
    });
  } catch (error) {
    rootStore.setNotify({
      type: 'error',
      message: getApiErrorMessage(error, 'LLM test failed'),
    });
  } finally {
    llmTestBusy.value = false;
  }
};

const disconnectServiceM8 = async () => {
  serviceM8Busy.value = true;
  serviceM8Error.value = null;
  try {
    serviceM8.value = await ziaSettingsService.disconnectServiceM8();
    emit('servicem8-updated');
  } catch (error) {
    serviceM8Error.value = getApiErrorMessage(error, 'Failed to disconnect ServiceM8');
  } finally {
    serviceM8Busy.value = false;
  }
};
</script>

<template>
  <form class="zia-settings-form" @submit="onSubmit">
    <p v-if="errorMessage" class="zia-settings-form__error">{{ errorMessage }}</p>

    <Card>
      <CardHeader>
        <CardTitle>LLM</CardTitle>
      </CardHeader>
      <CardContent class="zia-settings-form__grid">
        <FormField v-slot="{ componentField }" name="llm_api_format">
          <FormItem>
            <FormLabel>API format</FormLabel>
            <Select v-bind="componentField">
              <FormControl>
                <SelectTrigger>
                  <SelectValue placeholder="Select API format" />
                </SelectTrigger>
              </FormControl>
              <SelectContent>
                <SelectItem
                  v-for="option in ZIA_LLM_API_FORMAT_OPTIONS"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </SelectItem>
              </SelectContent>
            </Select>
            <FormMessage />
          </FormItem>
        </FormField>

        <FormField v-slot="{ componentField }" name="llm_api_url">
          <FormItem>
            <FormLabel>API URL</FormLabel>
            <FormControl>
              <Input v-bind="componentField" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>

        <FormField v-slot="{ componentField }" name="llm_model_id">
          <FormItem>
            <FormLabel>Model ID</FormLabel>
            <FormControl>
              <Input v-bind="componentField" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>

        <FormField v-slot="{ componentField }" name="llm_api_key">
          <FormItem>
            <FormLabel>API key</FormLabel>
            <InputRoot>
              <FormControl>
                <Input
                  v-bind="componentField"
                  :type="showLlmApiKey ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="Enter API key"
                />
                <InputPasswordToggle v-model="showLlmApiKey" />
              </FormControl>
            </InputRoot>
            <FormMessage />
          </FormItem>
        </FormField>
        <div class="zia-settings-form__actions zia-settings-form__full">
          <Button
            type="button"
            variant="secondary-outline"
            :disabled="llmTestBusy || isSubmitting"
            @click="testLlmConnection"
          >
            <Spinner v-if="llmTestBusy" class="zia-settings-form__btn-spinner" />
            Test LLM connection
          </Button>
        </div>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Daily caps</CardTitle>
      </CardHeader>
      <CardContent class="zia-settings-form__grid">
        <FormField v-slot="{ componentField }" name="website_daily_cap">
          <FormItem>
            <FormLabel>Website (per visitor)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="plugin_setup_daily_cap">
          <FormItem>
            <FormLabel>Plugin setup (per licence)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="plugin_post_setup_daily_cap">
          <FormItem>
            <FormLabel>Plugin after setup (per licence)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Prices</CardTitle>
      </CardHeader>
      <CardContent class="zia-settings-form__grid">
        <p v-pre class="zia-settings-form__hint zia-settings-form__full">
          Zia quotes these amounts everywhere (chat prompts and widget copy). Knowledge packs can use
          placeholders: {{price_subscription_monthly}}, {{price_subscription_yearly}},
          {{price_wordpress_tune_up}}, {{price_professional_install}}, {{price_website_quote_from}}.
        </p>
        <FormField v-slot="{ componentField }" name="price_currency">
          <FormItem>
            <FormLabel>Currency (ISO code)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" maxlength="3" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="price_subscription_monthly">
          <FormItem>
            <FormLabel>Subscription — monthly</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" step="0.01" min="0" placeholder="Optional" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="price_subscription_yearly">
          <FormItem>
            <FormLabel>Subscription — yearly</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" step="0.01" min="0" placeholder="Optional" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="price_wordpress_tune_up">
          <FormItem>
            <FormLabel>WordPress Tune-up</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" step="0.01" min="0" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="price_professional_install">
          <FormItem>
            <FormLabel>Professional Install</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" step="0.01" min="0" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="price_website_quote_from">
          <FormItem>
            <FormLabel>Website quote — from</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="number" step="0.01" min="0" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Destination emails</CardTitle>
      </CardHeader>
      <CardContent class="zia-settings-form__grid">
        <FormField v-slot="{ componentField }" name="support_email">
          <FormItem>
            <FormLabel>Support</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="email" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="install_email">
          <FormItem>
            <FormLabel>Install email</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="email" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="waitlist_email">
          <FormItem>
            <FormLabel>Waitlist</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="email" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="install_checkout_url">
          <FormItem>
            <FormLabel>Install checkout URL (website widget)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="url" placeholder="https://" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="websites_seo_url">
          <FormItem>
            <FormLabel>Websites &amp; SEO URL (website widget)</FormLabel>
            <FormControl>
              <Input
                v-bind="componentField"
                type="url"
                placeholder="https://zippio.com.au/websites-seo/"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="contact_url">
          <FormItem>
            <FormLabel>Contact URL (website widget)</FormLabel>
            <FormControl>
              <Input
                v-bind="componentField"
                type="url"
                placeholder="https://zippio.com.au/contact/"
              />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="website_quote_recipients">
          <FormItem class="zia-settings-form__full">
            <FormLabel>Website quote recipients (one per line)</FormLabel>
            <FormControl>
              <Textarea v-bind="componentField" class="zia-settings-form__textarea" rows="3" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="marketing_cors_origins">
          <FormItem class="zia-settings-form__full">
            <FormLabel>Marketing CORS origins (one per line)</FormLabel>
            <FormControl>
              <Textarea v-bind="componentField" class="zia-settings-form__textarea" rows="3" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Zippio ServiceM8</CardTitle>
      </CardHeader>
      <CardContent>
        <p v-if="serviceM8Error" class="zia-settings-form__error">{{ serviceM8Error }}</p>
        <p v-if="serviceM8?.connected" class="zia-settings-form__hint">
          Connected. ServiceM8 access tokens renew automatically (typically about every hour).
        </p>
        <p v-else class="zia-settings-form__hint">Not connected</p>
        <div class="zia-settings-form__actions">
          <Button
            v-if="!serviceM8?.connected"
            type="button"
            :disabled="serviceM8Busy"
            @click="connectServiceM8"
          >
            <Spinner v-if="serviceM8Busy" class="zia-settings-form__btn-spinner" />
            Connect ServiceM8
          </Button>
          <Button
            v-else
            type="button"
            variant="secondary-outline"
            :disabled="serviceM8Busy"
            @click="disconnectServiceM8"
          >
            Disconnect
          </Button>
        </div>
      </CardContent>
    </Card>

    <div class="zia-settings-form__actions">
      <Button type="submit" :disabled="isSubmitting">
        <Spinner v-if="isSubmitting" class="zia-settings-form__btn-spinner" />
        Save settings
      </Button>
    </div>
  </form>
</template>

<style scoped>
.zia-settings-form {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-settings-form__grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
  gap: calc(var(--spacing) * 4);
  align-items: start;
}

.zia-settings-form__full {
  grid-column: 1 / -1;
}

.zia-settings-form__textarea {
  min-height: 4rem;
}

.zia-settings-form__actions {
  display: flex;
  gap: calc(var(--spacing) * 2);
}

.zia-settings-form__error {
  color: var(--destructive);
}

.zia-settings-form__hint {
  color: var(--muted-foreground);
  font-size: 0.875rem;
}

.zia-settings-form__btn-spinner {
  width: 1rem;
  height: 1rem;
  margin-right: calc(var(--spacing) * 2);
}
</style>