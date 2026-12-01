<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/formatters';
import googleApiDashboardService from '@/services/google-api-dashboard.service';
import { useRootStore } from '@/stores/root';
import type { GoogleApiDashboardBalance } from '@/types/google-api-dashboard.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const rootStore = useRootStore();

const balanceData = ref<GoogleApiDashboardBalance | null>(null);
const isLoading = ref(true);
const isRefreshing = ref(false);
const errorMessage = ref<string | null>(null);

const loadBalance = async (refresh = false) => {
  if (refresh) {
    isRefreshing.value = true;
  } else {
    isLoading.value = true;
  }

  errorMessage.value = null;

  try {
    balanceData.value = await googleApiDashboardService.getBalance();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, 'Failed to load billing balance');
  } finally {
    isLoading.value = false;
    isRefreshing.value = false;
  }
};

onMounted(async () => {
  await loadBalance();
  rootStore.hidePageLoader();
});

const formattedBalance = computed(() => {
  const value = balanceData.value?.balance_usd;

  if (value == null) {
    return null;
  }

  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(value);
});

const checkedAtLabel = computed(() => {
  const checkedAt = balanceData.value?.checked_at;

  if (!checkedAt) {
    return null;
  }

  return formatDate(checkedAt);
});

const statusMessage = computed(() => {
  const status = balanceData.value?.status;

  if (status === 'credentials_missing') {
    return 'Upload billing credentials in Google API settings to display the live balance.';
  }

  if (status === 'balance_unavailable') {
    return 'Could not retrieve the balance from Google Cloud Billing. Check service account permissions and try again.';
  }

  return null;
});

const isBelowThreshold = computed(() => {
  const data = balanceData.value;

  if (!data || data.balance_usd == null || data.min_balance_threshold == null) {
    return false;
  }

  return data.balance_usd <= data.min_balance_threshold;
});
</script>

<template>
  <div class="dashboard-page">
    <div class="dashboard-page__header">
      <h1 class="dashboard-page__title">Dashboard</h1>
      <Button
        type="button"
        variant="primary-outline"
        :disabled="isLoading || isRefreshing"
        @click="loadBalance(true)"
      >
        <Spinner v-if="isRefreshing" class="dashboard-page__button-spinner" />
        <span v-else>Refresh balance</span>
      </Button>
    </div>

    <div v-if="isLoading" class="dashboard-page__loader">
      <Spinner />
    </div>

    <template v-else>
      <div v-if="errorMessage" class="dashboard-page__error">{{ errorMessage }}</div>

      <Card class="dashboard-page__balance-card">
        <CardHeader>
          <CardTitle>GCP billing balance</CardTitle>
          <CardDescription v-if="balanceData?.billing_account_name">
            {{ balanceData.billing_account_name }}
          </CardDescription>
        </CardHeader>
        <CardContent class="dashboard-page__balance-content">
          <p
            v-if="formattedBalance"
            class="dashboard-page__balance-value"
            :class="{ 'dashboard-page__balance-value--low': isBelowThreshold }"
          >
            {{ formattedBalance }}
          </p>
          <p v-else class="dashboard-page__balance-unavailable">—</p>

          <p v-if="checkedAtLabel" class="dashboard-page__meta">
            Last checked {{ checkedAtLabel }}
          </p>

          <p
            v-if="isBelowThreshold && balanceData?.min_balance_threshold != null"
            class="dashboard-page__alert"
          >
            Balance is at or below the notification threshold
            (${{ balanceData.min_balance_threshold.toFixed(2) }}).
          </p>

          <p v-if="statusMessage" class="dashboard-page__hint">
            {{ statusMessage }}
            <RouterLink
              v-if="balanceData?.status === 'credentials_missing'"
              to="/settings/google-api"
              class="dashboard-page__link"
            >
              Open Google API settings
            </RouterLink>
          </p>
        </CardContent>
      </Card>
    </template>
  </div>
</template>

<style scoped>
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 4);
  max-width: 40rem;
}

.dashboard-page__header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: calc(var(--spacing) * 3);
}

.dashboard-page__title {
  font-size: 1.5rem;
  font-weight: 600;
}

.dashboard-page__loader {
  display: flex;
  justify-content: center;
  padding: calc(var(--spacing) * 4);
}

.dashboard-page__balance-content {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
}

.dashboard-page__balance-value {
  font-size: 2.25rem;
  font-weight: 600;
  line-height: 1.2;
}

.dashboard-page__balance-value--low {
  color: var(--destructive);
}

.dashboard-page__balance-unavailable {
  font-size: 2.25rem;
  font-weight: 600;
  color: var(--muted-foreground);
}

.dashboard-page__meta,
.dashboard-page__hint {
  font-size: 0.875rem;
  color: var(--muted-foreground);
}

.dashboard-page__alert {
  font-size: 0.875rem;
  color: var(--destructive);
}

.dashboard-page__error {
  color: var(--destructive);
}

.dashboard-page__link {
  margin-left: calc(var(--spacing) * 1);
  color: var(--primary);
  text-decoration: underline;
}

.dashboard-page__button-spinner {
  width: 1rem;
  height: 1rem;
}
</style>
