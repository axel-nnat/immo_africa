<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('autorise un propriétaire avec moins de 2 annonces à publier', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    expect($owner->can('create', Listing::class))->toBeTrue();
});

it('bloque un propriétaire à sa 3e annonce gratuite (critère spécifique de l\'Étape 1)', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    Listing::factory()->count(2)->create(['owner_id' => $owner->id]);

    expect($owner->can('create', Listing::class))->toBeFalse();
});

it('refuse la publication à un demandeur (Tome II 1.2 : "ne peut pas publier d\'annonce")', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);

    expect($seeker->can('create', Listing::class))->toBeFalse();
});

it('refuse la publication "en tant qu\'agent" à un agent non certifié (critère spécifique de l\'Étape 1)', function () {
    $agent = User::factory()->create(['role' => 'agent', 'agent_certification_status' => 'pending']);

    expect($agent->can('create', Listing::class))->toBeFalse();
});

it('autorise la publication à un agent certifié', function () {
    $agent = User::factory()->create(['role' => 'agent', 'agent_certification_status' => 'certified']);

    expect($agent->can('create', Listing::class))->toBeTrue();
});

it('refuse la publication à un administrateur hors phase de lancement (accès strictement interne)', function () {
    config(['immoafrica.launch_mode' => false]);
    $admin = User::factory()->create(['role' => 'admin']);

    expect($admin->can('create', Listing::class))->toBeFalse();
});
