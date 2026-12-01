<?php

namespace App\Services;

use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GooglePlacesProxyService
{
  // Session tokens: https://developers.google.com/maps/documentation/places/web-service/session-tokens

  public function autocomplete(string $input, ?string $country, string $apiKey, ?string $sessionToken = null): Response
  {
    $body = ['input' => $input];

    if ($country !== null && $country !== '') {
      $body['includedRegionCodes'] = [strtoupper($country)];
    }

    if ($sessionToken !== null && $sessionToken !== '') {
      $body['sessionToken'] = $sessionToken;
    }

    $response = Http::timeout(15)
      ->acceptJson()
      ->withHeaders($this->placesApiHeaders($apiKey, (string) config('google_maps.places_autocomplete_field_mask')))
      ->post((string) config('google_maps.places_autocomplete_url'), $body);

    if ($response->failed()) {
      return $response;
    }

    $payload = $response->json();

    if (! is_array($payload)) {
      return $response;
    }

    return $this->legacyJsonResponse($this->mapAutocompleteToLegacy($payload), $response->status());
  }

  public function placeDetails(string $placeId, string $apiKey, ?string $sessionToken = null): Response
  {
    $url = rtrim((string) config('google_maps.places_details_url'), '/').'/'.rawurlencode($placeId);

    $query = [];
    if ($sessionToken !== null && $sessionToken !== '') {
      $query['sessionToken'] = $sessionToken;
    }

    $client = Http::timeout(15)
      ->acceptJson()
      ->withHeaders($this->placesApiHeaders($apiKey, (string) config('google_maps.places_details_field_mask')));

    $response = $query === []
      ? $client->get($url)
      : $client->get($url, $query);

    if ($response->failed()) {
      return $response;
    }

    $payload = $response->json();

    if (! is_array($payload)) {
      return $response;
    }

    return $this->legacyJsonResponse($this->mapPlaceDetailsToLegacy($payload), $response->status());
  }

  public function sanitizeResponseBody(array $data, string $apiKey): array
  {
    unset($data['api_key'], $data['proxy_api_key']);

    if ($apiKey === '') {
      return $data;
    }

    array_walk_recursive($data, static function (&$value) use ($apiKey): void {
      if (is_string($value) && str_contains($value, $apiKey)) {
        $value = '';
      }
    });

    return $data;
  }

  /**
   * @return array<string, string>
   */
  private function placesApiHeaders(string $apiKey, string $fieldMask): array
  {
    return [
      'X-Goog-Api-Key' => $apiKey,
      'X-Goog-FieldMask' => $fieldMask,
    ];
  }

  private function legacyJsonResponse(array $body, int $status): Response
  {
    return new Response(new PsrResponse(
      $status,
      ['Content-Type' => 'application/json'],
      (string) json_encode($body, JSON_THROW_ON_ERROR),
    ));
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array<string, mixed>
   */
  private function mapAutocompleteToLegacy(array $payload): array
  {
    $suggestions = $payload['suggestions'] ?? [];

    if (! is_array($suggestions) || $suggestions === []) {
      return ['status' => 'ZERO_RESULTS', 'predictions' => []];
    }

    $predictions = [];

    foreach ($suggestions as $suggestion) {
      if (! is_array($suggestion)) {
        continue;
      }

      $prediction = $suggestion['placePrediction'] ?? null;

      if (! is_array($prediction)) {
        continue;
      }

      $placeId = $prediction['placeId'] ?? $this->placeIdFromResourceName(
        is_string($prediction['place'] ?? null) ? $prediction['place'] : null,
      );
      $text = $prediction['text'] ?? null;
      $description = is_array($text) ? ($text['text'] ?? null) : null;

      if (! is_string($placeId) || $placeId === '' || ! is_string($description) || $description === '') {
        continue;
      }

      $predictions[] = [
        'description' => $description,
        'place_id' => $placeId,
      ];
    }

    if ($predictions === []) {
      return ['status' => 'ZERO_RESULTS', 'predictions' => []];
    }

    return ['status' => 'OK', 'predictions' => $predictions];
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array<string, mixed>
   */
  private function mapPlaceDetailsToLegacy(array $payload): array
  {
    $resourceId = $payload['id'] ?? null;
    $placeId = is_string($resourceId)
      ? ($this->placeIdFromResourceName($resourceId) ?? $resourceId)
      : null;

    $result = [
      'place_id' => $placeId,
      'formatted_address' => $payload['formattedAddress'] ?? null,
    ];

    if (isset($payload['addressComponents']) && is_array($payload['addressComponents'])) {
      $result['address_components'] = [];

      foreach ($payload['addressComponents'] as $component) {
        if (! is_array($component)) {
          continue;
        }

        $result['address_components'][] = [
          'long_name' => $component['longText'] ?? '',
          'short_name' => $component['shortText'] ?? '',
          'types' => $component['types'] ?? [],
        ];
      }
    }

    if (isset($payload['location']) && is_array($payload['location'])) {
      $latitude = $payload['location']['latitude'] ?? null;
      $longitude = $payload['location']['longitude'] ?? null;

      if (is_numeric($latitude) && is_numeric($longitude)) {
        $result['geometry'] = [
          'location' => [
            'lat' => (float) $latitude,
            'lng' => (float) $longitude,
          ],
        ];
      }
    }

    return ['status' => 'OK', 'result' => $result];
  }

  private function placeIdFromResourceName(?string $resourceName): ?string
  {
    if ($resourceName === null || $resourceName === '') {
      return null;
    }

    if (str_starts_with($resourceName, 'places/')) {
      return substr($resourceName, strlen('places/'));
    }

    return $resourceName;
  }
}
