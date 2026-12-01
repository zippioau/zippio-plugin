<?php

describe('install auth empty JSON request bodies', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureGoogleApiSettings();
    fakeFreemiusApiForInstall();
  });

  it('reaches validation when the signature covers postJson empty object bytes', function () {
    $response = $this->postJson(
      proxyGooglePath('autocomplete'),
      [],
      googlePlacesAuthHeaders('autocomplete', []),
    );

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['input']);
  });
});