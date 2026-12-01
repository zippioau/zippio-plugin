<?php

namespace App\Http\Controllers\Proxy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\PlacesAutocompleteRequest;
use App\Http\Requests\Proxy\PlacesPlaceDetailsRequest;
use App\Jobs\ForwardPlacesAutocompleteJob;
use App\Jobs\ForwardPlacesPlaceDetailsJob;
use App\Services\GoogleApiSettingsService;
use App\Services\GooglePlacesProxyService;
use Illuminate\Http\Client\Response as HttpClientResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class GooglePlacesProxyController extends Controller
{
  public function autocomplete(
    PlacesAutocompleteRequest $request,
    GoogleApiSettingsService $settingsService,
    GooglePlacesProxyService $placesProxyService,
  ): JsonResponse {
    $settings = $settingsService->current();

    if (! $settings->places_enabled) {
      return response()->json(['message' => 'Google Places is disabled'], 403);
    }

    $apiKey = $settings->google_api_key;

    if (! is_string($apiKey) || $apiKey === '') {
      return response()->json(['message' => 'Google API is not configured'], 503);
    }

    $validated = $request->validated();
    $input = $validated['input'];
    $country = $validated['country'] ?? null;
    $sessionToken = $validated['sessionToken'] ?? null;

    $response = Bus::dispatchNow(new ForwardPlacesAutocompleteJob($input, $country, $apiKey, $sessionToken));

    return $this->proxyJsonResponse($response, $placesProxyService, $apiKey);
  }

  public function placeDetails(
    PlacesPlaceDetailsRequest $request,
    GoogleApiSettingsService $settingsService,
    GooglePlacesProxyService $placesProxyService,
  ): JsonResponse {
    $settings = $settingsService->current();

    if (! $settings->places_enabled) {
      return response()->json(['message' => 'Google Places is disabled'], 403);
    }

    $apiKey = $settings->google_api_key;

    if (! is_string($apiKey) || $apiKey === '') {
      return response()->json(['message' => 'Google API is not configured'], 503);
    }

    $validated = $request->validated();
    $placeId = $validated['place_id'];
    $sessionToken = $validated['sessionToken'] ?? null;

    $response = Bus::dispatchNow(new ForwardPlacesPlaceDetailsJob($placeId, $apiKey, $sessionToken));

    return $this->proxyJsonResponse($response, $placesProxyService, $apiKey);
  }

  private function proxyJsonResponse(
    HttpClientResponse $response,
    GooglePlacesProxyService $placesProxyService,
    string $apiKey,
  ): JsonResponse {
    if ($response->failed()) {
      Log::warning('places_proxy.google_upstream_failed', [
        'status' => $response->status(),
        'body' => mb_substr($response->body(), 0, 500),
      ]);

      return response()->json([
        'message' => $this->upstreamFailureMessage($response),
      ], $this->upstreamFailureStatus($response));
    }

    $decoded = $response->json();

    if (! is_array($decoded)) {
      Log::warning('places_proxy.google_upstream_invalid_json', [
        'status' => $response->status(),
        'body' => mb_substr($response->body(), 0, 500),
      ]);

      return response()->json([
        'message' => 'Address service is temporarily unavailable. Please try again later.',
      ], 502);
    }

    $decoded = $placesProxyService->sanitizeResponseBody($decoded, $apiKey);

    return response()->json($decoded, 200);
  }

  private function upstreamFailureMessage(HttpClientResponse $response): string
  {
    $googleMessage = $this->googleApiErrorMessage($response);
    if ($googleMessage !== null && $this->looksLikeGoogleApiKeyProblem($googleMessage)) {
      return 'Google API is not configured';
    }

    return 'Address service is temporarily unavailable. Please try again later.';
  }

  private function upstreamFailureStatus(HttpClientResponse $response): int
  {
    $status = $response->status();
    if (in_array($status, [401, 403], true) || $this->looksLikeGoogleApiKeyProblem($this->googleApiErrorMessage($response) ?? '')) {
      return 503;
    }

    return 502;
  }

  private function looksLikeGoogleApiKeyProblem(string $message): bool
  {
    $lower = strtolower($message);

    return str_contains($lower, 'api key')
      || str_contains($lower, 'apikey')
      || str_contains($lower, 'permission denied');
  }

  private function googleApiErrorMessage(HttpClientResponse $response): ?string
  {
    $decoded = $response->json();
    if (! is_array($decoded)) {
      return null;
    }

    $error = $decoded['error'] ?? null;
    if (! is_array($error)) {
      return null;
    }

    $message = $error['message'] ?? null;
    if (is_string($message) && $message !== '') {
      return $message;
    }

    $details = $error['details'] ?? null;
    if (! is_array($details)) {
      return null;
    }

    foreach ($details as $detail) {
      if (! is_array($detail)) {
        continue;
      }

      $detailMessage = $detail['message'] ?? ($detail['reason'] ?? null);
      if (is_string($detailMessage) && $detailMessage !== '') {
        return $detailMessage;
      }
    }

    return null;
  }
}
