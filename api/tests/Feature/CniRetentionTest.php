<?php

use App\Enums\CniReviewStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('purge les fichiers CNI après la durée configurée et conserve le statut de vérification', function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-11-03 10:00:00');
    config(['immoafrica.cni_retention_months' => 60]);

    $paths = ['cni/1/front.jpg', 'cni/1/back.jpg'];
    Storage::disk('local')->put($paths[0], 'front');
    Storage::disk('local')->put($paths[1], 'back');
    $user = User::factory()->create([
        'cni_review_status' => CniReviewStatus::Verified,
        'cni_verified_at' => now()->subMonths(60)->subDay(),
        'cni_document_paths' => $paths,
    ]);

    $this->artisan('users:purge-expired-cni')->assertExitCode(0);

    Storage::disk('local')->assertMissing($paths[0]);
    Storage::disk('local')->assertMissing($paths[1]);
    expect($user->fresh()->cni_document_paths)->toBeNull()
        ->and($user->fresh()->cni_review_status)->toBe(CniReviewStatus::Verified);
});

it('ne purge pas une CNI encore dans sa période de conservation', function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-11-03 10:00:00');
    $path = 'cni/2/front.jpg';
    Storage::disk('local')->put($path, 'front');
    $user = User::factory()->create([
        'cni_verified_at' => now()->subMonths(59),
        'cni_document_paths' => [$path],
    ]);

    $this->artisan('users:purge-expired-cni')->assertExitCode(0);

    Storage::disk('local')->assertExists($path);
    expect($user->fresh()->cni_document_paths)->toBe([$path]);
});

afterEach(function () {
    Carbon::setTestNow();
});
