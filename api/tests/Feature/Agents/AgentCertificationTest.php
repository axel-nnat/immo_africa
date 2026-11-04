<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

it('soumet une certification agent avec SLA 48h et badge en attente', function () {
    $agent = User::factory()->create(['role' => 'agent']);

    $this->actingAs($agent)
        ->post('/api/v1/agents/me/certification', [
            'professional_card' => UploadedFile::fake()->create('card.pdf', 200, 'application/pdf'),
            'identity_document' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'accreditation' => UploadedFile::fake()->create('accreditation.pdf', 200, 'application/pdf'),
        ])
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.sla_hours', 48)
        ->assertJsonPath('data.badge', false);

    $agent->refresh();
    expect($agent->agent_certification_status)->toBe('pending')
        ->and($agent->agent_certification_documents)->toHaveKey('professional_card');
});

it('approuve une certification et active le badge agent', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $agent = User::factory()->create(['role' => 'agent', 'agent_certification_status' => 'pending']);

    $this->actingAs($admin)
        ->postJson('/api/v1/admin/agents/'.$agent->id.'/certification', ['status' => 'certified'])
        ->assertOk()
        ->assertJsonPath('data.status', 'certified')
        ->assertJsonPath('data.badge', true)
        ->assertJsonPath('data.sla_hours', 48);

    $agent->refresh();
    expect($agent->agent_certification_status)->toBe('certified');
});

it('refuse à un agent non certifié davoir plus de 100 annonces actives', function () {
    $agent = User::factory()->create(['role' => 'agent', 'agent_certification_status' => 'certified']);
    Listing::factory()->count(100)->create(['owner_id' => $agent->id, 'status' => 'published']);

    expect($agent->can('create', Listing::class))->toBeFalse();
});
