<?php

return [
  'places_autocomplete_url' => 'https://places.googleapis.com/v1/places:autocomplete',
  'places_details_url' => 'https://places.googleapis.com/v1/places',
  'places_autocomplete_field_mask' => 'suggestions.placePrediction.placeId,suggestions.placePrediction.text',
  'places_details_field_mask' => 'id,formattedAddress,addressComponents,location',
];
