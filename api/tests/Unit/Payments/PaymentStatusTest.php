<?php

use App\Enums\PaymentStatus;

it('autorise exactement les transitions prévues', function (PaymentStatus $from, PaymentStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    'pending → succeeded' => [PaymentStatus::Pending, PaymentStatus::Succeeded, true],
    'pending → failed' => [PaymentStatus::Pending, PaymentStatus::Failed, true],
    'pending → expired' => [PaymentStatus::Pending, PaymentStatus::Expired, true],
    'pending → needs_review' => [PaymentStatus::Pending, PaymentStatus::NeedsReview, true],
    'failed → pending (relance)' => [PaymentStatus::Failed, PaymentStatus::Pending, true],
    'failed → succeeded (interdit)' => [PaymentStatus::Failed, PaymentStatus::Succeeded, false],
    'expired → succeeded (interdit)' => [PaymentStatus::Expired, PaymentStatus::Succeeded, false],
    'expired → needs_review' => [PaymentStatus::Expired, PaymentStatus::NeedsReview, true],
    'needs_review → succeeded (résolution manuelle)' => [PaymentStatus::NeedsReview, PaymentStatus::Succeeded, true],
    'succeeded → pending (interdit)' => [PaymentStatus::Succeeded, PaymentStatus::Pending, false],
    'succeeded → failed (interdit)' => [PaymentStatus::Succeeded, PaymentStatus::Failed, false],
]);

it('un paiement réussi est définitif', function () {
    expect(PaymentStatus::Succeeded->allowedNext())->toBe([]);
});

it('fromValue accepte une enum, une string valide, et renvoie null sinon', function () {
    expect(PaymentStatus::fromValue(PaymentStatus::Pending))->toBe(PaymentStatus::Pending)
        ->and(PaymentStatus::fromValue('succeeded'))->toBe(PaymentStatus::Succeeded)
        ->and(PaymentStatus::fromValue('nimportequoi'))->toBeNull()
        ->and(PaymentStatus::fromValue(null))->toBeNull();
});
