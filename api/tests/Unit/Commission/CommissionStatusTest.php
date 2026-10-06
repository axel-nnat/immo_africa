<?php

use App\Enums\CommissionStatus;

it('autorise exactement les transitions prévues', function (CommissionStatus $from, CommissionStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    'accrued → released' => [CommissionStatus::Accrued, CommissionStatus::Released, true],
    'accrued → cancelled' => [CommissionStatus::Accrued, CommissionStatus::Cancelled, true],
    'accrued → paid_out (interdit, il faut être exigible)' => [CommissionStatus::Accrued, CommissionStatus::PaidOut, false],
    'released → paid_out' => [CommissionStatus::Released, CommissionStatus::PaidOut, true],
    'released → cancelled' => [CommissionStatus::Released, CommissionStatus::Cancelled, true],
    'released → accrued (interdit)' => [CommissionStatus::Released, CommissionStatus::Accrued, false],
    'paid_out → cancelled (interdit)' => [CommissionStatus::PaidOut, CommissionStatus::Cancelled, false],
    'paid_out → released (interdit)' => [CommissionStatus::PaidOut, CommissionStatus::Released, false],
    'cancelled → released (interdit)' => [CommissionStatus::Cancelled, CommissionStatus::Released, false],
]);

it('un versement et une annulation sont définitifs', function () {
    expect(CommissionStatus::PaidOut->allowedNext())->toBe([])
        ->and(CommissionStatus::Cancelled->allowedNext())->toBe([]);
});
