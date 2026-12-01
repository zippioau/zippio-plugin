<?php

namespace App\Services;

use App\Support\GoogleMoneyParser;
use Illuminate\Support\Facades\Http;

class GoogleCloudBillingBalanceService
{
  public function __construct(
    private readonly GoogleServiceAccountTokenService $tokenService,
  ) {}

  public function fetchRemainingBalanceUsd(array $credentials): ?float
  {
    $projectId = $credentials['project_id'] ?? null;

    if (! is_string($projectId) || $projectId === '') {
      return null;
    }

    $accessToken = $this->tokenService->accessTokenFromCredentials(
      $credentials,
      (array) config('google_billing.oauth_scopes'),
    );

    if ($accessToken === null) {
      return null;
    }

    $billingAccountName = $this->resolveBillingAccountName($accessToken, $projectId);

    if ($billingAccountName === null) {
      return null;
    }

    $balanceFromCredits = $this->fetchBalanceFromCreditSummaries($accessToken, $billingAccountName);

    if ($balanceFromCredits !== null) {
      return $balanceFromCredits;
    }

    return $this->fetchBalanceFromBudgets($accessToken, $billingAccountName);
  }

  public function resolveBillingAccountNameForProject(array $credentials): ?string
  {
    $projectId = $credentials['project_id'] ?? null;

    if (! is_string($projectId) || $projectId === '') {
      return null;
    }

    $accessToken = $this->tokenService->accessTokenFromCredentials(
      $credentials,
      (array) config('google_billing.oauth_scopes'),
    );

    if ($accessToken === null) {
      return null;
    }

    return $this->resolveBillingAccountName($accessToken, $projectId);
  }

  private function resolveBillingAccountName(string $accessToken, string $projectId): ?string
  {
    $baseUrl = rtrim((string) config('google_billing.cloud_billing_base_url'), '/');
    $response = Http::withToken($accessToken)
      ->acceptJson()
      ->timeout(15)
      ->get($baseUrl.'/projects/'.$projectId.'/billingInfo');

    if ($response->failed()) {
      return null;
    }

    $billingEnabled = $response->json('billingEnabled');

    if ($billingEnabled !== true) {
      return null;
    }

    $billingAccountName = $response->json('billingAccountName');

    return is_string($billingAccountName) && $billingAccountName !== '' ? $billingAccountName : null;
  }

  private function fetchBalanceFromCreditSummaries(string $accessToken, string $billingAccountName): ?float
  {
    $baseUrl = rtrim((string) config('google_billing.cloud_billing_base_url'), '/');
    $response = Http::withToken($accessToken)
      ->acceptJson()
      ->timeout(15)
      ->get($baseUrl.'/'.$billingAccountName.'/creditSummaries');

    if ($response->failed()) {
      return null;
    }

    $summaries = $response->json('creditSummaries');

    if (! is_array($summaries) || $summaries === []) {
      return null;
    }

    $total = 0.0;
    $hasAmount = false;

    foreach ($summaries as $summary) {
      if (! is_array($summary)) {
        continue;
      }

      $remaining = GoogleMoneyParser::toFloat($summary['remainingAmount'] ?? null);

      if ($remaining === null) {
        continue;
      }

      $hasAmount = true;
      $total += $remaining;
    }

    return $hasAmount ? $total : null;
  }

  private function fetchBalanceFromBudgets(string $accessToken, string $billingAccountName): ?float
  {
    $billingAccountId = $this->billingAccountIdFromName($billingAccountName);

    if ($billingAccountId === null) {
      return null;
    }

    $baseUrl = rtrim((string) config('google_billing.billing_budgets_base_url'), '/');
    $response = Http::withToken($accessToken)
      ->acceptJson()
      ->timeout(15)
      ->get($baseUrl.'/billingAccounts/'.$billingAccountId.'/budgets');

    if ($response->failed()) {
      return null;
    }

    $budgets = $response->json('budgets');

    if (! is_array($budgets) || $budgets === []) {
      return null;
    }

    foreach ($budgets as $budget) {
      if (! is_array($budget)) {
        continue;
      }

      $specified = GoogleMoneyParser::toFloat($budget['amount']['specifiedAmount'] ?? null);
      $spent = GoogleMoneyParser::toFloat($budget['amount']['lastPeriodAmount'] ?? null);

      if ($specified === null || $spent === null) {
        continue;
      }

      return max(0, $specified - $spent);
    }

    return null;
  }

  private function billingAccountIdFromName(string $billingAccountName): ?string
  {
    if (! str_starts_with($billingAccountName, 'billingAccounts/')) {
      return null;
    }

    $id = substr($billingAccountName, strlen('billingAccounts/'));

    return $id !== '' ? $id : null;
  }
}
