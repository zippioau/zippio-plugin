<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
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

/** Matches `zia:purge-chat-logs` retention (--days=90). */
const ZIA_CHAT_LOG_MAX_FILTER_DAYS = 90;

const ZIA_CHAT_LOGS_PER_PAGE = 10;

const chatLogs = ref<ZiaChatLog[]>([]);
const chatLogsPagination = ref<ApiResponse['pagination'] | null>(null);
const chatLogsPage = ref(1);
const chatLogsFromDate = ref<Date | null>(null);
const chatLogsToDate = ref<Date | null>(null);
const chatLogsLoading = ref(false);
const chatLogsError = ref<string | null>(null);

const startOfDay = (date: Date) => {
  const d = new Date(date);
  d.setHours(0, 0, 0, 0);
  return d;
};

const addDays = (date: Date, days: number) => {
  const d = startOfDay(date);
  d.setDate(d.getDate() + days);
  return d;
};

const chatLogsToday = computed(() => startOfDay(new Date()));

const chatLogsEarliestDate = computed(() =>
  addDays(chatLogsToday.value, -ZIA_CHAT_LOG_MAX_FILTER_DAYS),
);

const chatLogsFromMinDate = computed(() => {
  if (!chatLogsToDate.value) {
    return chatLogsEarliestDate.value;
  }
  const byRange = addDays(chatLogsToDate.value, -ZIA_CHAT_LOG_MAX_FILTER_DAYS);
  return byRange > chatLogsEarliestDate.value ? byRange : chatLogsEarliestDate.value;
});

const chatLogsFromMaxDate = computed(() => {
  if (chatLogsToDate.value) {
    return startOfDay(chatLogsToDate.value);
  }
  return chatLogsToday.value;
});

const chatLogsToMinDate = computed(() => {
  if (chatLogsFromDate.value) {
    return startOfDay(chatLogsFromDate.value);
  }
  return chatLogsEarliestDate.value;
});

const chatLogsToMaxDate = computed(() => {
  if (chatLogsFromDate.value) {
    const byRange = addDays(chatLogsFromDate.value, ZIA_CHAT_LOG_MAX_FILTER_DAYS);
    return byRange < chatLogsToday.value ? byRange : chatLogsToday.value;
  }
  return chatLogsToday.value;
});

const normalizeChatLogsDateFilter = () => {
  const earliest = chatLogsEarliestDate.value;
  const today = chatLogsToday.value;

  if (chatLogsFromDate.value) {
    let from = startOfDay(chatLogsFromDate.value);
    if (from < earliest) {
      from = earliest;
    }
    if (from > today) {
      from = today;
    }
    if (chatLogsToDate.value) {
      const to = startOfDay(chatLogsToDate.value);
      const minFrom = addDays(to, -ZIA_CHAT_LOG_MAX_FILTER_DAYS);
      if (from < minFrom) {
        from = minFrom > earliest ? minFrom : earliest;
      }
      if (from > to) {
        from = to;
      }
    }
    if (from.getTime() !== chatLogsFromDate.value.getTime()) {
      chatLogsFromDate.value = from;
    }
  }

  if (chatLogsToDate.value) {
    let to = startOfDay(chatLogsToDate.value);
    if (to > today) {
      to = today;
    }
    if (to < earliest) {
      to = earliest;
    }
    if (chatLogsFromDate.value) {
      const from = startOfDay(chatLogsFromDate.value);
      const maxTo = addDays(from, ZIA_CHAT_LOG_MAX_FILTER_DAYS);
      if (to > maxTo) {
        to = maxTo < today ? maxTo : today;
      }
      if (to < from) {
        to = from;
      }
    }
    if (to.getTime() !== chatLogsToDate.value.getTime()) {
      chatLogsToDate.value = to;
    }
  }
};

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
  normalizeChatLogsDateFilter();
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
          :min-date="chatLogsFromMinDate"
          :max-date="chatLogsFromMaxDate"
        />
        <DatePicker
          v-model="chatLogsToDate"
          placeholder="To date"
          button-class="zia-chat-logs__date"
          :min-date="chatLogsToMinDate"
          :max-date="chatLogsToMaxDate"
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