<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it("permet à un admin d'approuver une CNI en attente de relecture manuelle", function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $adminToken = $admin->createToken('test')->plainTextToken;

    $target = User::factory()->create(['cni_review_status' => 'pending_manual_review']);

    $response = $this->withToken($adminToken)->postJson("/api/v1/admin/users/{$target->id}/cni-review", [
        'approve' => true,
    ]);

    $response->assertOk();
    expect($target->fresh()->cni_verified_at)->not->toBeNull()
        ->and($target->fresh()->cni_review_status->value)->toBe('verified');

    $this->assertDatabaseHas('admin_logs', [
        'admin_id' => $admin->id,
        'action' => 'cni.approved',
        'subject_type' => User::class,
        'subject_id' => $target->id,
    ]);
});

it('permet à un admin de rejeter une CNI en attente de relecture manuelle', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $adminToken = $admin->createToken('test')->plainTextToken;

    $target = User::factory()->create(['cni_review_status' => 'pending_manual_review']);

    $this->withToken($adminToken)->postJson("/api/v1/admin/users/{$target->id}/cni-review", [
        'approve' => false,
    ])->assertOk();

    expect($target->fresh()->cni_verified_at)->toBeNull()
        ->and($target->fresh()->cni_review_status->value)->toBe('rejected');
});

it("rejette l'accès à un non-administrateur", function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $token = $owner->createToken('test')->plainTextToken;
    $target = User::factory()->create(['cni_review_status' => 'pending_manual_review']);

    $this->withToken($token)->postJson("/api/v1/admin/users/{$target->id}/cni-review", [
        'approve' => true,
    ])->assertStatus(403);
});
