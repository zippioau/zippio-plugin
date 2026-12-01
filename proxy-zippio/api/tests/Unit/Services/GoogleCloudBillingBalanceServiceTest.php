<?php

use App\Services\GoogleCloudBillingBalanceService;
use Illuminate\Support\Facades\Http;

describe('GoogleCloudBillingBalanceService', function () {
  function fakeBillingInfo(bool $enabled, string $accountName = 'billingAccounts/012345-678901-ABCDEF'): void
  {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => $enabled,
        'billingAccountName' => $accountName,
      ], 200),
    ]);
  }

  it('returns null when project_id is missing from credentials', function () {
    $service = app(GoogleCloudBillingBalanceService::class);

    expect($service->fetchRemainingBalanceUsd(['type' => 'service_account']))->toBeNull()
      ->and($service->resolveBillingAccountNameForProject(['type' => 'service_account']))->toBeNull();
  });

  it('returns null when OAuth token exchange fails', function () {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
    ]);

    $credentials = sampleGoogleServiceAccountCredentials();
    $service = app(GoogleCloudBillingBalanceService::class);

    expect($service->fetchRemainingBalanceUsd($credentials))->toBeNull()
      ->and($service->resolveBillingAccountNameForProject($credentials))->toBeNull();
  });

  it('resolves billing account name when billing is enabled on the project', function () {
    fakeBillingInfo(true);

    $service = app(GoogleCloudBillingBalanceService::class);
    $accountName = $service->resolveBillingAccountNameForProject(sampleGoogleServiceAccountCredentials());

    expect($accountName)->toBe('billingAccounts/012345-678901-ABCDEF');

    Http::assertSent(function ($request) {
      return $request->method() === 'GET'
        && str_ends_with($request->url(), '/projects/sample-project/billingInfo')
        && $request->header('Authorization')[0] === 'Bearer test-token';
    });
  });

  it('returns null billing account when billing is disabled on the project', function () {
    fakeBillingInfo(false);

    $service = app(GoogleCloudBillingBalanceService::class);

    expect($service->resolveBillingAccountNameForProject(sampleGoogleServiceAccountCredentials()))->toBeNull();
  });

  it('sums remaining amounts from credit summaries', function () {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => '25']],
          ['remainingAmount' => ['currencyCode' => 'USD', 'units' => '10', 'nanos' => 500000000]],
        ],
      ], 200),
    ]);

    $balance = app(GoogleCloudBillingBalanceService::class)
      ->fetchRemainingBalanceUsd(sampleGoogleServiceAccountCredentials());

    expect($balance)->toBe(35.5);
  });

  it('falls back to billing budgets when credit summaries are empty', function () {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([
        'creditSummaries' => [],
      ], 200),
      'billingbudgets.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/budgets' => Http::response([
        'budgets' => [
          [
            'amount' => [
              'specifiedAmount' => ['currencyCode' => 'USD', 'units' => '100'],
              'lastPeriodAmount' => ['currencyCode' => 'USD', 'units' => '35'],
            ],
          ],
        ],
      ], 200),
    ]);

    $balance = app(GoogleCloudBillingBalanceService::class)
      ->fetchRemainingBalanceUsd(sampleGoogleServiceAccountCredentials());

    expect($balance)->toBe(65.0);
  });

  it('does not return a negative balance from budget fallback', function () {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response([
        'billingEnabled' => true,
        'billingAccountName' => 'billingAccounts/012345-678901-ABCDEF',
      ], 200),
      'cloudbilling.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/creditSummaries' => Http::response([], 404),
      'billingbudgets.googleapis.com/v1/billingAccounts/012345-678901-ABCDEF/budgets' => Http::response([
        'budgets' => [
          [
            'amount' => [
              'specifiedAmount' => ['currencyCode' => 'USD', 'units' => '20'],
              'lastPeriodAmount' => ['currencyCode' => 'USD', 'units' => '50'],
            ],
          ],
        ],
      ], 200),
    ]);

    $balance = app(GoogleCloudBillingBalanceService::class)
      ->fetchRemainingBalanceUsd(sampleGoogleServiceAccountCredentials());

    expect($balance)->toBe(0.0);
  });

  it('returns null when billing info request fails', function () {
    Http::fake([
      'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token'], 200),
      'cloudbilling.googleapis.com/v1/projects/sample-project/billingInfo' => Http::response('forbidden', 403),
    ]);

    $service = app(GoogleCloudBillingBalanceService::class);

    expect($service->fetchRemainingBalanceUsd(sampleGoogleServiceAccountCredentials()))->toBeNull();
  });
});
