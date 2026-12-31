<?php

use App\Http\Controllers\Api\V1\SiteStatsController;
use App\Models\SiteEvent;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| Administration complète depuis le site : réglages, équipe, statistiques.
*/

function panelAdmin(array $attributes = []): User
{
    return User::factory()->create([
        'phone' => '+237690000077',
        'role' => 'admin',
        'password' => 'un-mot-de-passe-solide',
        ...$attributes,
    ]);
}

function trackEvent(array $payload, string $agent = 'Mozilla/5.0 (Linux; Android 14) Mobile'): TestResponse
{
    return test()->call('POST', '/api/v1/track', [], [], [], [
        'CONTENT_TYPE' => 'text/plain',
        'HTTP_USER_AGENT' => $agent,
    ], json_encode($payload));
}

it('donne le numéro de Render tant que l’équipe ne l’a pas changé', function () {
    config(['immoafrica.contact_whatsapp' => '+237688000000']);

    $this->getJson('/api/v1/site-settings')
        ->assertOk()
        ->assertJsonPath('data.contact_whatsapp', '+237688000000')
        ->assertJsonPath('data.contact_phone', '+237688000000')
        ->assertJsonPath('data.facebook_url', null);
});

it('enregistre les coordonnées choisies dans l’administration', function () {
    Sanctum::actingAs(panelAdmin());

    $this->putJson('/api/v1/admin/site-settings', [
        'contact_whatsapp' => '+237677112233',
        'contact_email' => 'contact@exemple.cm',
        'facebook_url' => 'https://facebook.com/immoafrica',
    ])->assertOk();

    $this->getJson('/api/v1/site-settings')
        ->assertJsonPath('data.contact_whatsapp', '+237677112233')
        ->assertJsonPath('data.contact_phone', '+237677112233')
        ->assertJsonPath('data.contact_email', 'contact@exemple.cm')
        ->assertJsonPath('data.facebook_url', 'https://facebook.com/immoafrica');
});

it('refuse un numéro ou un lien mal écrit', function () {
    Sanctum::actingAs(panelAdmin());

    $this->putJson('/api/v1/admin/site-settings', ['contact_whatsapp' => '12345', 'tiktok_url' => 'tiktok.com/x'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['contact_whatsapp', 'tiktok_url']);
});

it('réserve les réglages et les statistiques à l’équipe', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    $this->putJson('/api/v1/admin/site-settings', ['contact_whatsapp' => '+237677112233'])->assertForbidden();
    $this->getJson('/api/v1/admin/stats')->assertForbidden();
    $this->postJson('/api/v1/admin/team', [])->assertForbidden();
});

it('ajoute un membre qui peut ensuite se connecter', function () {
    Sanctum::actingAs(panelAdmin());

    $this->postJson('/api/v1/admin/team', [
        'name' => 'Awa Ngono',
        'phone' => '+237655443322',
        'password' => 'mot-de-passe-awa-2027',
    ])->assertCreated();

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237655443322',
        'password' => 'mot-de-passe-awa-2027',
    ])->assertOk()->assertJsonPath('data.user.role', 'admin');
});

it('refuse un numéro déjà dans l’équipe', function () {
    Sanctum::actingAs(panelAdmin());

    $this->postJson('/api/v1/admin/team', [
        'name' => 'Doublon',
        'phone' => '+237690000077',
        'password' => 'mot-de-passe-doublon',
    ])->assertStatus(422);
});

it('retire un membre, mais ni soi-même ni le compte principal', function () {
    config(['immoafrica.admin_phone' => '+237611111111']);
    $me = panelAdmin();
    $main = User::factory()->create(['phone' => '+237611111111', 'role' => 'admin']);
    $other = User::factory()->create(['phone' => '+237622222222', 'role' => 'admin', 'password' => 'un-autre-mot-de-passe']);
    Sanctum::actingAs($me);

    $this->deleteJson("/api/v1/admin/team/{$me->id}")->assertStatus(422);
    $this->deleteJson("/api/v1/admin/team/{$main->id}")->assertStatus(422);
    $this->deleteJson("/api/v1/admin/team/{$other->id}")->assertOk();

    expect($other->fresh()->role)->toBeNull();
    $this->getJson('/api/v1/admin/team')->assertOk()->assertJsonCount(2, 'data.items');
});

it('change son mot de passe avec l’ancien', function () {
    $me = panelAdmin();
    Sanctum::actingAs($me);

    $this->putJson('/api/v1/admin/password', [
        'current_password' => 'faux',
        'password' => 'nouveau-mot-de-passe-2027',
        'password_confirmation' => 'nouveau-mot-de-passe-2027',
    ])->assertStatus(422);

    $this->putJson('/api/v1/admin/password', [
        'current_password' => 'un-mot-de-passe-solide',
        'password' => 'nouveau-mot-de-passe-2027',
        'password_confirmation' => 'nouveau-mot-de-passe-2027',
    ])->assertOk();

    expect(Hash::check('nouveau-mot-de-passe-2027', $me->fresh()->password))->toBeTrue();
});

it('compte les visites et les clics sans garder d’adresse IP', function () {
    trackEvent(['type' => 'view', 'visitor' => 'visiteur-0001', 'path' => '/annonce/5?utm_source=facebook'])->assertNoContent();
    trackEvent(['type' => 'view', 'visitor' => 'visiteur-0001', 'path' => '/recherche'])->assertNoContent();
    trackEvent(['type' => 'view', 'visitor' => 'visiteur-0002', 'path' => '/', 'referrer' => 'https://www.google.com/'])->assertNoContent();
    trackEvent(['type' => 'click', 'visitor' => 'visiteur-0002', 'path' => '/', 'kind' => 'whatsapp', 'label' => 'Écrire sur WhatsApp', 'target' => 'https://wa.me/237600000000'])->assertNoContent();
    // Robots ignorés.
    trackEvent(['type' => 'view', 'visitor' => 'robot-000001', 'path' => '/'], 'Googlebot/2.1')->assertNoContent();

    expect(SiteEvent::count())->toBe(4);
    expect(SiteEvent::where('path', '/annonce/5')->value('source'))->toBe('facebook');
    expect(SiteEvent::where('path', '/')->where('type', 'view')->value('source'))->toBe('google.com');

    Sanctum::actingAs(panelAdmin());
    $this->getJson('/api/v1/admin/stats?days=7')
        ->assertOk()
        ->assertJsonPath('data.totals.visitors', 2)
        ->assertJsonPath('data.totals.today_visitors', 2)
        ->assertJsonPath('data.totals.views', 3)
        ->assertJsonPath('data.totals.whatsapp_clicks', 1)
        ->assertJsonCount(7, 'data.daily')
        ->assertJsonPath('data.daily.6.visitors', 2)
        ->assertJsonPath('data.clicks.0.label', 'Écrire sur WhatsApp');
});

it('refuse un événement mal formé', function () {
    trackEvent(['type' => 'autre', 'visitor' => 'x', 'path' => 'pas-un-chemin'])->assertStatus(422);
    expect(SiteEvent::count())->toBe(0);
});

it('efface les statistiques de plus de 13 mois', function () {
    SiteEvent::create(['type' => 'view', 'day' => now()->subMonths(14)->toDateString(), 'visitor' => 'ancien-0001', 'path' => '/']);
    SiteEvent::create(['type' => 'view', 'day' => now()->toDateString(), 'visitor' => 'recent-0001', 'path' => '/']);

    expect(SiteStatsController::prune())->toBe(1);
    expect(SiteEvent::count())->toBe(1);
});

it('ne montre pas l’empreinte du mot de passe dans les réglages publics', function () {
    SiteSetting::put('admin_password_fingerprint', 'abc');

    $this->getJson('/api/v1/site-settings')->assertJsonMissingPath('data.admin_password_fingerprint');
});
