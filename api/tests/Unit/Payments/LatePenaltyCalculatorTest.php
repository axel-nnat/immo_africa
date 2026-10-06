<?php

use App\Services\Payments\Installments\LatePenaltyCalculator;

function due(string $date = '2026-10-01 18:00:00'): DateTimeImmutable
{
    return new DateTimeImmutable($date);
}

it('ne facture rien avant l\'échéance ni le jour même', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->penaltyFor(75000, due(), due('2026-09-28')))->toBe(0)
        ->and($calc->penaltyFor(75000, due(), due('2026-10-01 23:59:00')))->toBe(0);
});

it('ne facture rien pendant le délai de grâce, bornes incluses', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->daysLate(due(), due('2026-10-04')))->toBe(3)
        ->and($calc->penaltyFor(75000, due(), due('2026-10-04')))->toBe(0);
});

it('facture la pénalité dès le lendemain du dernier jour de grâce', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->daysLate(due(), due('2026-10-05')))->toBe(4)
        ->and($calc->penaltyFor(75000, due(), due('2026-10-05')))->toBe(1500);
});

it('arrondit la pénalité AU-DESSUS au multiple de 5', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    // 2 % de 33 335 = 666,7 → 667 → 670
    expect($calc->penaltyFor(33335, due(), due('2026-10-10')))->toBe(670);
});

it('la pénalité est unique : identique 4 jours ou 40 jours après', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->penaltyFor(75000, due(), due('2026-10-05')))->toBe($calc->penaltyFor(75000, due(), due('2026-11-10')));
});

it('ignore l\'heure de la journée', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->penaltyFor(75000, due('2026-10-01 23:59:00'), due('2026-10-05 00:01:00')))->toBe(1500);
});

it('une pénalité à 0 % ne facture jamais rien', function () {
    $calc = new LatePenaltyCalculator(0.0, 3, 5);

    expect($calc->penaltyFor(75000, due(), due('2026-12-01')))->toBe(0);
});

it('ne facture rien sur un montant nul ou négatif', function () {
    $calc = new LatePenaltyCalculator(2.0, 3, 5);

    expect($calc->penaltyFor(0, due(), due('2026-12-01')))->toBe(0)
        ->and($calc->penaltyFor(-5000, due(), due('2026-12-01')))->toBe(0);
});

it('gère un pourcentage décimal sans erreur de flottant', function () {
    $calc = new LatePenaltyCalculator(2.5, 0, 5);

    // 2,5 % de 40 000 = 1 000 exactement
    expect($calc->penaltyFor(40000, due(), due('2026-10-03')))->toBe(1000);
});
