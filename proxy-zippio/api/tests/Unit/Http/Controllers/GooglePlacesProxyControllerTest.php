<?php

describe('GooglePlacesProxyController hot path', function () {
  it('forwards autocomplete and place details via synchronous Bus dispatchNow', function () {
    $source = file_get_contents(app_path('Http/Controllers/Proxy/GooglePlacesProxyController.php'));

    expect($source)
      ->toContain('Bus::dispatchNow(new ForwardPlacesAutocompleteJob')
      ->and($source)->toContain('Bus::dispatchNow(new ForwardPlacesPlaceDetailsJob');
  });
});