<?php

it('serves the web app manifest to guests under the application name', function () {
    config(['app.name' => 'Gudang Pusat']);

    $this->get(route('manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson(['name' => 'Gudang Pusat', 'short_name' => 'Gudang Pusat']);
});
