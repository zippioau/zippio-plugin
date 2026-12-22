<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useForm } from 'vee-validate';
import { toTypedSchema } from '@vee-validate/zod';
import * as z from 'zod';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input, InputPasswordToggle, InputRoot } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { DatePicker } from '@/components/ui/date-picker';
import { Pagination } from '@/components/ui/pagination';
import { Spinner } from '@/components/ui/spinner';
import { usePagination } from '@/composables/shared';
import ziaSettingsService from '@/services/zia-settings.service';
import type { ApiResponse } from '@/types/api.types';
import { useRootStore } from '@/stores/root';
import type {
  TestZiaLlmPayload,
  UpdateZiaSettingsPayload,
  ZiaChatLog,
  ZiaChatLogsQueryParams,
  ZiaKnowledgePack,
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
  initialPacks?: ZiaKnowledgePack[];
  initialServiceM8?: ZiaServiceM8Connection | null;
  errorMessage?: string | null;
  isSubmitting?: boolean;
}>(), {
  initialSettings: null,
  initialPacks: () => [],
  initialServiceM8: null,
  errorMessage: null,
  isSubmitting: false,
});

const emit = defineEmits<{
  (e: 'submit', value: ZiaSettingsFormSubmit): void;
  (e: 'packs-updated'): void;
  (e: 'servicem8-updated'): void;
}>();

const rootStore = useRootStore();

const showLlmApiKey = ref(false);
const llmTestBusy = ref(false);
const packs = ref<ZiaKnowledgePack[]>([...props.initialPacks]);
const serviceM8 = ref<ZiaServiceM8Connection | null>(props.initialServiceM8);
const packBusyId = ref<number | null>(null);
const packError = ref<string | null>(null);
const serviceM8Busy = ref(false);
const serviceM8Error = ref<string | null>(null);
const ZIA_CHAT_LOGS_PER_PAGE = 10;

const chatLogs = ref<ZiaChatLog[]>([]);
const chatLogsPagination = ref<ApiResponse['pagination'] | null>(null);
const chatLogsPage = ref(1);
const chatLogsFromDate = ref<Date | null>(null);
const chatLogsToDate = ref<Date | null>(null);
const chatLogsLoading = ref(false);
const chatLogsError = ref<string | null>(null);

const { pageNumbers: chatLogPageNumbers } = usePagination(chatLogsPagination, chatLogsPage);

const dateToQueryParam = (date: Date) => {
  const yyyy = date.getFullYear();
  const mm = String(date.getMonth() + 1).padStart(2, '0');
  const dd = String(date.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
};

const buildChatLogsQuery = (): ZiaChatLogsQueryParams => {
  const params: ZiaChatLogsQueryParams = {
    page: chatLogsPage.value,
    per_page: ZIA_CHAT_LOGS_PER_PAGE,
  };

  if (chatLogsFromDate.value) {
    params.created_from = dateToQueryParam(chatLogsFromDate.value);
  }
  if (chatLogsToDate.value) {
    params.created_to = dateToQueryParam(chatLogsToDate.value);
  }

  return params;
};

const loadChatLogs = async () => {
  chatLogsLoading.value = true;
  chatLogsError.value = null;
  try {
    const response = await ziaSettingsService.listChatLogs(buildChatLogsQuery());
    if (response.success) {
      chatLogs.value = response.data ?? [];
      chatLogsPagination.value = response.pagination ?? null;
    } else {
      chatLogsError.value = 'Failed to load chat logs';
      chatLogs.value = [];
      chatLogsPagination.value = null;
    }
  } catch (error) {
    chatLogsError.value = getApiErrorMessage(error, 'Failed to load chat logs');
    chatLogs.value = [];
    chatLogsPagination.value = null;
  } finally {
    chatLogsLoading.value = false;
  }
};

const onChatLogsPageChange = (page: number) => {
  chatLogsPage.value = page;
  void loadChatLogs();
};

const clearChatLogsDateFilter = () => {
  chatLogsFromDate.value = null;
  chatLogsToDate.value = null;
};

watch([chatLogsFromDate, chatLogsToDate], () => {
  chatLogsPage.value = 1;
  void loadChatLogs();
});

onMounted(() => {
  void loadChatLogs();
});

const formatChatLogTranscript = (log: ZiaChatLog) => JSON.stringify(log.transcript, null, 2);

const linesToList = (value: string) => value
  .split('\n')
  .map((line) => line.trim())
  .filter((line) => line.length > 0);

const listToLines = (value: string[] | undefined) => (value ?? []).join('\n');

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
  waitlist_email: z.string().email(),
  website_quote_recipients: z.string(),
  marketing_cors_origins: z.string(),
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
  waitlist_email: data?.waitlist_email ?? '',
  website_quote_recipients: listToLines(data?.website_quote_recipients),
  marketing_cors_origins: listToLines(data?.marketing_cors_origins),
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

watch(() => props.initialPacks, (value) => {
  packs.value = [...value];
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
    waitlist_email: values.waitlist_email,
    website_quote_recipients: linesToList(values.website_quote_recipients),
    marketing_cors_origins: linesToList(values.marketing_cors_origins),
  };

  if (
    values.llm_api_key
    && values.llm_api_key !== storedLlmApiKey.value
  ) {
    payload.llm_api_key = values.llm_api_key;
  }

  emit('submit', { payload });
});

const savePack = async (pack: ZiaKnowledgePack) => {
  packBusyId.value = pack.id;
  packError.value = null;
  try {
  await ziaSettingsService.updateKnowledgePack(pack.id, {
    body: pack.body,
    is_fallback: pack.is_fallback,
    plugin_version: pack.is_fallback ? null : pack.plugin_version,
  });
    emit('packs-updated');
  } catch (error) {
    packError.value = getApiErrorMessage(error, 'Failed to save knowledge pack');
  } finally {
    packBusyId.value = null;
  }
};

const addVersionedPack = async () => {
  packError.value = null;
  try {
    await ziaSettingsService.createKnowledgePack({
      plugin_version: '1.0.0',
      body: '',
    });
    emit('packs-updated');
  } catch (error) {
    packError.value = getApiErrorMessage(error, 'Failed to create knowledge pack');
  }
};

const markFallback = async (pack: ZiaKnowledgePack) => {
  pack.is_fallback = true;
  await savePack(pack);
};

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
          <FormItem class="zia-settings-form__full">
            <FormLabel>Install checkout URL (website widget)</FormLabel>
            <FormControl>
              <Input v-bind="componentField" type="url" placeholder="https://" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="website_quote_recipients">
          <FormItem class="zia-settings-form__full">
            <FormLabel>Website quote recipients (one per line)</FormLabel>
            <FormControl>
              <textarea v-bind="componentField" class="zia-settings-form__textarea" rows="3" />
            </FormControl>
            <FormMessage />
          </FormItem>
        </FormField>
        <FormField v-slot="{ componentField }" name="marketing_cors_origins">
          <FormItem class="zia-settings-form__full">
            <FormLabel>Marketing CORS origins (one per line)</FormLabel>
            <FormControl>
              <textarea v-bind="componentField" class="zia-settings-form__textarea" rows="3" />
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
          Connected
          <span v-if="serviceM8.expires_at">(token expires {{ serviceM8.expires_at }})</span>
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

    <Card>
      <CardHeader>
        <CardTitle>Knowledge packs</CardTitle>
      </CardHeader>
      <CardContent>
        <p v-if="packError" class="zia-settings-form__error">{{ packError }}</p>
        <div v-for="pack in packs" :key="pack.id" class="zia-settings-form__pack">
          <div class="zia-settings-form__pack-meta">
            <span v-if="pack.is_fallback">Fallback pack</span>
            <span v-else>Version {{ pack.plugin_version }}</span>
            <Button
              v-if="!pack.is_fallback"
              type="button"
              variant="secondary-outline"
              :disabled="packBusyId === pack.id"
              @click="markFallback(pack)"
            >
              Use as fallback
            </Button>
          </div>
          <textarea v-model="pack.body" class="zia-settings-form__textarea" rows="8" />
          <Button
            type="button"
            :disabled="packBusyId === pack.id"
            @click="savePack(pack)"
          >
            Save pack
          </Button>
        </div>
        <Button type="button" variant="secondary-outline" @click="addVersionedPack">Add version pack</Button>
      </CardContent>
    </Card>

    <Card>
      <CardHeader>
        <CardTitle>Recent chat logs</CardTitle>
      </CardHeader>
      <CardContent class="zia-settings-form__chat-logs">
        <div class="zia-settings-form__chat-log-filters">
          <DatePicker
            v-model="chatLogsFromDate"
            placeholder="From date"
            button-class="zia-settings-form__chat-log-date"
          />
          <DatePicker
            v-model="chatLogsToDate"
            placeholder="To date"
            button-class="zia-settings-form__chat-log-date"
          />
          <Button
            type="button"
            variant="primary"
            class="zia-settings-form__chat-log-clear"
            :disabled="!chatLogsFromDate && !chatLogsToDate"
            @click="clearChatLogsDateFilter"
          >
            Clear dates
          </Button>
        </div>

        <p v-if="chatLogsError" class="zia-settings-form__error">{{ chatLogsError }}</p>
        <div v-else-if="chatLogsLoading" class="zia-settings-form__chat-logs-loader">
          <Spinner />
        </div>
        <template v-else>
          <p v-if="chatLogs.length === 0" class="zia-settings-form__hint">No chat logs match your filters.</p>
          <div v-for="log in chatLogs" :key="log.id" class="zia-settings-form__chat-log">
            <p class="zia-settings-form__chat-log-meta">
              <strong>{{ log.channel }}</strong>
              <span v-if="log.created_at"> · {{ log.created_at }}</span>
              <span v-if="log.plugin_version"> · v{{ log.plugin_version }}</span>
            </p>
            <pre class="zia-settings-form__chat-log-transcript">{{ formatChatLogTranscript(log) }}</pre>
          </div>
          <Pagination
            :pagination="chatLogsPagination"
            :current-page="chatLogsPage"
            :page-numbers="chatLogPageNumbers"
            @change="onChatLogsPageChange"
          />
        </template>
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
  width: 100%;
  min-height: 4rem;
  padding: calc(var(--spacing) * 2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  font: inherit;
}

.zia-settings-form__pack {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
  margin-bottom: calc(var(--spacing) * 4);
}

.zia-settings-form__pack-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: calc(var(--spacing) * 2);
  font-weight: 600;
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

.zia-settings-form__chat-logs {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-settings-form__chat-log-filters {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: calc(var(--spacing) * 2);
}

.zia-settings-form__chat-log-filters :deep(.ui-date-picker) {
  flex: 0 0 auto;
}

.zia-settings-form__chat-log-filters :deep(.zia-settings-form__chat-log-date) {
  width: 11rem;
  background-color: transparent;
  border: 1px solid var(--border);
  border-color: var(--border);
  color: var(--foreground);
}

.zia-settings-form__chat-log-filters :deep(.zia-settings-form__chat-log-date:hover) {
  background-color: transparent;
  border-color: var(--border);
  color: var(--foreground);
}

.zia-settings-form__chat-log-filters :deep(.ui-date-picker__trigger--placeholder) {
  color: var(--muted-foreground);
}

.zia-settings-form__chat-log-clear {
  flex-shrink: 0;
}

.zia-settings-form__chat-logs-loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}

.zia-settings-form__chat-log {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
}

.zia-settings-form__chat-log-meta {
  font-size: 0.875rem;
  color: var(--muted-foreground);
}

.zia-settings-form__chat-log-transcript {
  margin: 0;
  padding: calc(var(--spacing) * 2);
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--muted);
  color: var(--foreground);
  font-size: 0.75rem;
  line-height: 1.5;
  overflow-x: auto;
  white-space: pre-wrap;
}

.dark .zia-settings-form__chat-log-transcript {
  background: var(--accent);
  color: var(--foreground);
  border-color: var(--border);
}
</style>