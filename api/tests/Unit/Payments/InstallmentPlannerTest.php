<?php

use App\Services\Payments\Installments\InstallmentPlanner;

function firstDue(): DateTimeImmutable
{
    return new DateTimeImmutable('2026-10-01 14:30:00');
}

it('découpe un montant divisible en versements égaux', function () {
    $plan = (new InstallmentPlanner(3, 10, 5))->plan(150000, 3, firstDue());

    expect(array_map(fn ($i) => $i->amount, $plan))->toBe([50000, 50000, 50000]);
});

it('répartit le reliquat sur les premiers versements, jamais sur le dernier', function () {
    $plan = (new InstallmentPlanner(3, 10, 5))->plan(100010, 3, firstDue());

    expect(array_map(fn ($i) => $i->amount, $plan))->toBe([33340, 33335, 33335]);
});

it('garantit somme exacte et montants multiples de 5 sur de nombreux cas', function (int $total, int $count) {
    $plan = (new InstallmentPlanner(3, 10, 5))->plan($total, $count, firstDue());

    expect(count($plan))->toBe($count)
        ->and(array_sum(array_map(fn ($i) => $i->amount, $plan)))->toBe($total);

    foreach ($plan as $installment) {
        expect($installment->amount % 5)->toBe(0)->and($installment->amount)->toBeGreaterThan(0);
    }
})->with([
    [2000, 2], [2005, 2], [5000, 3], [100005, 3], [100010, 3], [99995, 2], [75000, 3], [15, 3], [333335, 3],
]);

it('un seul versement renvoie le montant complet à la date demandée', function () {
    $plan = (new InstallmentPlanner)->plan(75000, 1, firstDue());

    expect($plan)->toHaveCount(1)
        ->and($plan[0]->amount)->toBe(75000)
        ->and($plan[0]->index)->toBe(1)
        ->and($plan[0]->dueOn->format('Y-m-d'))->toBe('2026-10-01');
});

it('espace les échéances de l\'intervalle configuré et numérote à partir de 1', function () {
    $plan = (new InstallmentPlanner(3, 10, 5))->plan(150000, 3, firstDue());

    expect(array_map(fn ($i) => $i->index, $plan))->toBe([1, 2, 3])
        ->and(array_map(fn ($i) => $i->dueOn->format('Y-m-d'), $plan))->toBe(['2026-10-01', '2026-10-11', '2026-10-21']);
});

it('refuse un nombre de versements hors bornes', function (int $count) {
    expect(fn () => (new InstallmentPlanner(3, 10, 5))->plan(150000, $count, firstDue()))
        ->toThrow(InvalidArgumentException::class);
})->with([0, -1, 4]);

it('refuse un total nul, négatif ou non multiple de 5', function (int $total) {
    expect(fn () => (new InstallmentPlanner(3, 10, 5))->plan($total, 2, firstDue()))
        ->toThrow(InvalidArgumentException::class);
})->with([0, -5000, 50003]);

it('refuse un montant trop faible pour le nombre de versements', function () {
    expect(fn () => (new InstallmentPlanner(3, 10, 5))->plan(5, 2, firstDue()))
        ->toThrow(InvalidArgumentException::class);
});

it('respecte un plafond de versements configuré plus bas', function () {
    expect(fn () => (new InstallmentPlanner(2, 10, 5))->plan(150000, 3, firstDue()))
        ->toThrow(InvalidArgumentException::class);
});
