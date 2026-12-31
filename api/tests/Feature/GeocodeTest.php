<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('trouve un repère sur la carte et garde la réponse en cache', function () {
    Http::fake([
        'nominatim.openstreetmap.org/*' => Http::response([
            ['lat' => '4.0702', 'lon' => '9.7621', 'display_name' => 'Carrefour Kotto, Bonamoussadi, Douala V, Wouri, Littoral, Cameroun'],
        ]),
    ]);
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $this->getJson('/api/v1/geocode?q=Carrefour%20Kotto&city=Douala')
        ->assertOk()
        ->assertJsonPath('data.results.0.label', 'Carrefour Kotto, Bonamoussadi, Douala V')
        ->assertJsonPath('data.results.0.lat', 4.0702);
    $this->getJson('/api/v1/geocode?q=carrefour%20kotto&city=Douala')->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_contains($request->url(), 'countrycodes=cm'));
});

it('prévient quand le service de carte ne répond pas', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response('', 500)]);
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $this->getJson('/api/v1/geocode?q=Bonapriso')->assertStatus(503);
});

it('réserve la recherche de lieu aux personnes connectées', function () {
    $this->getJson('/api/v1/geocode?q=Bonapriso')->assertUnauthorized();
});
