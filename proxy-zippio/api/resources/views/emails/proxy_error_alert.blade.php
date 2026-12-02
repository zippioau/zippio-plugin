<div>
  @if ($isTest)
    <div>This is a test proxy error alert from {{ $appName }}. No proxy failure occurred.</div>
  @else
    <div>A customer-facing external proxy request failed on {{ $appName }}.</div>
  @endif
  <div>Time: {{ $occurredAt }}</div>
  <div>Request ID: {{ $requestId }}</div>
  <div>Endpoint: {{ $endpoint }}</div>
  <div>Failure class: {{ $failureClass }}</div>
  <div>Message: {{ $safeMessage }}</div>
</div>