<div>
  <div>The remaining Google Cloud billing balance for {{ $appName }} is below your configured threshold.</div>
  <div>Current balance: ${{ number_format($balanceUsd, 2) }}</div>
  <div>Threshold: ${{ number_format($thresholdUsd, 2) }}</div>
  @if ($billingAccountName)
    <div>Billing account: {{ $billingAccountName }}</div>
  @endif
</div>
