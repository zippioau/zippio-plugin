<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DatePicker } from '@/components/ui/date-picker';
import { Pagination } from '@/components/ui/pagination';
import { Spinner } from '@/components/ui/spinner';
import { usePagination } from '@/composables/shared';
import ziaSettingsService from '@/services/zia-settings.service';
import type { ApiResponse } from '@/types/api.types';
import type { ZiaChatLog, ZiaChatLogsQueryParams } from '@/types/zia-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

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
</script>

<template>
  <Card class="zia-chat-logs">
    <CardHeader>
      <CardTitle>Recent chat logs</CardTitle>
    </CardHeader>
    <CardContent class="zia-chat-logs__content">
      <div class="zia-chat-logs__filters">
        <DatePicker
          v-model="chatLogsFromDate"
          placeholder="From date"
          button-class="zia-chat-logs__date"
        />
        <DatePicker
          v-model="chatLogsToDate"
          placeholder="To date"
          button-class="zia-chat-logs__date"
        />
        <Button
          type="button"
          variant="primary"
          class="zia-chat-logs__clear"
          :disabled="!chatLogsFromDate && !chatLogsToDate"
          @click="clearChatLogsDateFilter"
        >
          Clear dates
        </Button>
      </div>

      <p v-if="chatLogsError" class="zia-chat-logs__error">{{ chatLogsError }}</p>
      <div v-else-if="chatLogsLoading" class="zia-chat-logs__loader">
        <Spinner />
      </div>
      <template v-else>
        <p v-if="chatLogs.length === 0" class="zia-chat-logs__hint">No chat logs match your filters.</p>
        <div v-for="log in chatLogs" :key="log.id" class="zia-chat-logs__entry">
          <p class="zia-chat-logs__meta">
            <strong>{{ log.channel }}</strong>
            <span v-if="log.created_at"> · {{ log.created_at }}</span>
            <span v-if="log.plugin_version"> · v{{ log.plugin_version }}</span>
          </p>
          <pre class="zia-chat-logs__transcript">{{ formatChatLogTranscript(log) }}</pre>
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
</template>

<style scoped>
.zia-chat-logs__content {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
}

.zia-chat-logs__filters {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: calc(var(--spacing) * 2);
}

.zia-chat-logs__filters :deep(.ui-date-picker) {
  flex: 0 0 auto;
}

.zia-chat-logs__filters :deep(.zia-chat-logs__date) {
  width: 11rem;
  background-color: transparent;
  border: 1px solid var(--border);
  border-color: var(--border);
  color: var(--foreground);
}

.zia-chat-logs__filters :deep(.zia-chat-logs__date:hover) {
  background-color: transparent;
  border-color: var(--border);
  color: var(--foreground);
}

.zia-chat-logs__filters :deep(.ui-date-picker__trigger--placeholder) {
  color: var(--muted-foreground);
}

.zia-chat-logs__clear {
  flex-shrink: 0;
}

.zia-chat-logs__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}

.zia-chat-logs__error {
  color: var(--destructive);
}

.zia-chat-logs__hint {
  color: var(--muted-foreground);
  font-size: 0.875rem;
}

.zia-chat-logs__entry {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
}

.zia-chat-logs__meta {
  font-size: 0.875rem;
  color: var(--muted-foreground);
}

.zia-chat-logs__transcript {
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

.dark .zia-chat-logs__transcript {
  background: var(--accent);
  color: var(--foreground);
  border-color: var(--border);
}
</style>