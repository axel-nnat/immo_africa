<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use App\Services\Bookings\BookingStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('enforces the complete booking transition matrix', function () {
    $machine = app(BookingStateMachine::class);
    $allowed = [
        BookingStatus::Requested->value => [
            BookingStatus::Preauthorized,
            BookingStatus::PaymentFailed,
            BookingStatus::Cancelled,
        ],
        BookingStatus::Preauthorized->value => [
            BookingStatus::Accepted,
            BookingStatus::PaymentFailed,
            BookingStatus::Declined,
            BookingStatus::AutoDeclined,
            BookingStatus::Cancelled,
        ],
        BookingStatus::Accepted->value => [BookingStatus::Completed, BookingStatus::Cancelled],
        BookingStatus::PaymentFailed->value => [],
        BookingStatus::Declined->value => [],
        BookingStatus::AutoDeclined->value => [],
        BookingStatus::Cancelled->value => [],
        BookingStatus::Completed->value => [],
    ];
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (BookingStatus::cases() as $from) {
        foreach (BookingStatus::cases() as $to) {
            $expected = in_array($to, $allowed[$from->value], true);
            if ($from === BookingStatus::Accepted && $to === BookingStatus::Cancelled) {
                expect($machine->canTransition($from, $to))->toBeFalse()
                    ->and($machine->canTransition($from, $to, $admin))->toBeTrue();
            } else {
                expect($machine->canTransition($from, $to))->toBe($expected);
            }
        }
    }
});

it('blocks dates only for requested, preauthorized and accepted bookings', function () {
    expect(BookingStatus::dateBlocking())->toBe([
        BookingStatus::Requested,
        BookingStatus::Preauthorized,
        BookingStatus::Accepted,
    ]);
});

it('records every successful transition and its timestamp atomically', function () {
    $booking = Booking::factory()->create();
    $actor = User::factory()->create();

    $updated = app(BookingStateMachine::class)->transition(
        $booking,
        BookingStatus::Preauthorized,
        $actor,
        ['gateway' => 'simulated'],
    );

    expect($updated->status)->toBe(BookingStatus::Preauthorized)
        ->and($updated->preauthorized_at)->not->toBeNull()
        ->and($updated->statusHistories)->toHaveCount(1)
        ->and($updated->statusHistories->first()->from_status)->toBe(BookingStatus::Requested->value)
        ->and($updated->statusHistories->first()->to_status)->toBe(BookingStatus::Preauthorized->value)
        ->and($updated->statusHistories->first()->actor_id)->toBe($actor->id)
        ->and($updated->statusHistories->first()->metadata)->toBe(['gateway' => 'simulated']);
});

it('rejects an invalid transition without recording history', function () {
    $booking = Booking::factory()->create();

    expect(fn () => app(BookingStateMachine::class)->transition($booking, BookingStatus::Completed))
        ->toThrow(InvalidBookingTransitionException::class);

    expect(BookingStatusHistory::query()->count())->toBe(0);
});

it('allows only administrators to cancel an accepted booking', function () {
    $booking = Booking::factory()->accepted()->create();

    expect(fn () => app(BookingStateMachine::class)->transition($booking, BookingStatus::Cancelled))
        ->toThrow(InvalidBookingTransitionException::class);

    $admin = User::factory()->create(['role' => 'admin']);
    $updated = app(BookingStateMachine::class)->transition($booking, BookingStatus::Cancelled, $admin);

    expect($updated->status)->toBe(BookingStatus::Cancelled)
        ->and($updated->cancelled_at)->not->toBeNull();
});

it('keeps status history immutable', function () {
    $booking = Booking::factory()->create();
    $history = BookingStatusHistory::query()->create([
        'booking_id' => $booking->id,
        'from_status' => null,
        'to_status' => BookingStatus::Requested->value,
    ]);

    expect(fn () => $history->update(['to_status' => BookingStatus::Accepted->value]))
        ->toThrow(LogicException::class);
});
