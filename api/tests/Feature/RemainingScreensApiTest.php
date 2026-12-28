<?php

use App\Enums\BookingStatus;
use App\Enums\BoostOrderStatus;
use App\Models\AdminLog;
use App\Models\Booking;
use App\Models\BoostOrder;
use App\Models\Listing;
use App\Models\User;
use Database\Seeders\InspectionCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function bookingFor(string $status, string $ownerRole = 'owner'): Booking
{
    return Booking::factory()->create([
        'listing_id' => Listing::factory()->event()->create([
            'owner_id' => User::factory()->create(['role' => $ownerRole])->id, 'status' => 'published',
        ])->id,
        'seeker_id' => User::factory()->create(['role' => 'seeker'])->id,
        'status' => $status,
        'reference' => 'IA-ABCDEFGH2345',
    ]);
}

it('shows phone numbers in a booking only once it is accepted', function (string $status, bool $visible) {
    $booking = bookingFor($status);
    $phone = fn (User $user) => $visible ? $user->phone : null;

    $this->actingAs($booking->seeker)->getJson("/api/v1/bookings/{$booking->id}")
        ->assertOk()
        ->assertJsonPath('data.owner.phone', $phone($booking->listing->owner))
        ->assertJsonPath('data.reference', 'IA-ABCDEFGH2345');
    $this->actingAs($booking->listing->owner)->getJson('/api/v1/bookings')
        ->assertOk()
        ->assertJsonPath('data.0.seeker.phone', $phone($booking->seeker))
        // Le propriétaire la découvre quand le client la lui présente.
        ->assertJsonPath('data.0.reference', null);
})->with([['preauthorized', false], ['declined', false], ['accepted', true]]);

it('verifies an arrival with the reference typed by the owner or agent', function (string $role) {
    $booking = bookingFor('accepted', $role);
    $url = '/api/v1/bookings/verify-qr';

    $this->actingAs($booking->listing->owner)->postJson($url, ['token' => 'ia-abcdefgh2345'])
        ->assertOk()->assertJsonPath('data.guest_name', $booking->seeker->publicName());
    $this->postJson($url, ['token' => 'IA-ZZZZZZZZZZZZ'])->assertStatus(422);
    $this->actingAs(User::factory()->create(['role' => 'owner']))->postJson($url, ['token' => 'IA-ABCDEFGH2345'])->assertForbidden();

    $booking->update(['status' => BookingStatus::Cancelled]);
    $this->actingAs($booking->listing->owner)->postJson($url, ['token' => 'IA-ABCDEFGH2345'])->assertStatus(422);
})->with(['owner', 'agent']);

it('refuses bookings in production while payments are simulated', function () {
    $listing = Listing::factory()->event()->create();
    $this->app['env'] = 'production';

    $this->actingAs(User::factory()->create(['role' => 'seeker']))->postJson('/api/v1/bookings', [
        'listing_id' => $listing->id, 'start_at' => today()->addDays(5)->toDateString(), 'end_at' => today()->addDays(6)->toDateString(),
    ], ['Idempotency-Key' => 'cle-de-test'])->assertStatus(503);
    expect(Booking::count())->toBe(0);
});

it('boosts a listing only after payment, and adds the days to a running boost', function () {
    config(['cinetpay.api_key' => '']);
    $this->freezeSecond();
    $listing = Listing::factory()->create(['status' => 'published']);
    $this->actingAs($listing->owner);
    $boost = function () use ($listing): int {
        $order = $this->postJson("/api/v1/listings/{$listing->id}/boost", ['plan' => 'one_week'])->assertCreated()->json('data.id');
        $payment = $this->postJson("/api/v1/boost-orders/{$order}/pay")->assertCreated()->json('data.id');
        expect($this->postJson("/api/v1/boost-orders/{$order}/pay")->json('data.id'))->toBe($payment);
        expect(BoostOrder::find($order)->status)->toBe(BoostOrderStatus::Pending);
        $this->postJson("/api/v1/payments/{$payment}/simulated-answer", ['accepted' => true])->assertOk();

        return $order;
    };

    $order = $boost();
    expect($listing->fresh()->boosted_until->equalTo(now()->addDays(7)))->toBeTrue();
    $this->postJson("/api/v1/boost-orders/{$order}/pay")->assertConflict();
    $boost();
    expect($listing->fresh()->boosted_until->equalTo(now()->addDays(14)))->toBeTrue();

    $this->actingAs(User::factory()->create(['role' => 'owner']))->postJson("/api/v1/boost-orders/{$order}/pay")->assertNotFound();
});

it('lets only administrators read a CNI, and logs each view', function () {
    Storage::fake('local');
    $paths = [];
    foreach (['recto', 'verso'] as $side) {
        $paths[] = UploadedFile::fake()->image("{$side}.jpg")->store('cni/1', 'local');
    }
    $person = User::factory()->create(['role' => 'seeker']);
    $person->forceFill(['cni_document_paths' => $paths, 'cni_review_status' => 'pending_manual_review'])->save();
    $file = "/api/v1/admin/users/{$person->id}/cni/recto";

    $this->actingAs($person)->getJson($file)->assertForbidden();
    $this->getJson('/api/v1/admin/identities')->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $list = $this->actingAs($admin)->getJson('/api/v1/admin/identities')->assertOk()
        ->assertJsonPath('data.identities.0.files', ['recto' => 'image', 'verso' => 'image']);
    expect($list->getContent())->not->toContain('cni/1');
    $this->get($file)->assertOk();
    expect(AdminLog::where(['admin_id' => $admin->id, 'action' => 'cni.viewed', 'subject_id' => $person->id])->count())->toBe(1);

    $this->postJson("/api/v1/admin/users/{$person->id}/cni-review", ['approve' => false, 'note' => 'Verso flou'])->assertOk();
    $this->getJson('/api/v1/admin/identities')->assertJsonPath('data.total', 0);
    $this->actingAs($person->fresh())->getJson('/api/v1/users/me')->assertJsonPath('data.cni_review_note', 'Verso flou');
});

it('lists the 47 criteria by weighted category and the listings nobody visited first', function () {
    $this->seed(InspectionCriteriaSeeder::class);
    $visited = Listing::factory()->create(['status' => 'published', 'published_at' => now()->subWeek()]);
    $visited->forceFill(['indice_immoafrica' => 80])->save();
    $new = Listing::factory()->create(['status' => 'published', 'published_at' => now()]);
    Listing::factory()->create(['status' => 'draft']);

    $this->actingAs(User::factory()->create(['role' => 'owner']))->getJson('/api/v1/admin/inspections')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    expect($this->getJson('/api/v1/admin/inspections')->assertOk()->json('data.listings.*.id'))->toBe([$new->id, $visited->id]);

    $criteria = $this->getJson('/api/v1/admin/inspection-criteria')->assertOk();
    expect($criteria->json('data.*.weight'))->toEqual([20, 18, 20, 22, 10, 10])
        ->and($criteria->json('data.*.criteria.*.id'))->toHaveCount(47);
});

it('accepte un budget maximum seul, pour une recherche comme pour une alerte', function () {
    config(['scout.driver' => 'collection']);
    app()->setLocale('fr');
    $this->actingAs(User::factory()->create(['role' => 'seeker']), 'sanctum');

    $this->postJson('/api/v1/saved-searches', ['name' => 'Studio', 'usage_class' => 'residential', 'price_max' => 100000])
        ->assertCreated();
    $this->getJson('/api/v1/search?price_max=100000')->assertJsonMissingValidationErrors('price_max');
    $this->getJson('/api/v1/search?price_min=5000&price_max=1000')
        ->assertUnprocessable()
        ->assertJsonPath('errors.price_max.0', 'Le champ « budget maximum » doit être supérieur ou égal à 5000.');
});
