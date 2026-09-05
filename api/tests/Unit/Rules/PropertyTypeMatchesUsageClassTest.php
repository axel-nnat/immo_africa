<?php

use App\Rules\PropertyTypeMatchesUsageClass;

function validationFails(string $usageClass, string $propertyType): bool
{
    $failed = false;

    (new PropertyTypeMatchesUsageClass($usageClass))->validate(
        'property_type',
        $propertyType,
        function () use (&$failed) {
            $failed = true;
        },
    );

    return $failed;
}

it('accepte les types résidentiels pour la classe residential', function () {
    foreach (['studio', 'apartment', 'villa', 'room', 'shared'] as $type) {
        expect(validationFails('residential', $type))->toBeFalse();
    }
});

it('rejette les types business pour la classe residential', function () {
    foreach (['office', 'shop', 'warehouse', 'land'] as $type) {
        expect(validationFails('residential', $type))->toBeTrue();
    }
});

it('accepte les types business pour la classe business', function () {
    foreach (['office', 'shop', 'warehouse', 'land'] as $type) {
        expect(validationFails('business', $type))->toBeFalse();
    }
});

it('rejette les types résidentiels pour la classe business', function () {
    foreach (['studio', 'apartment', 'villa', 'room', 'shared'] as $type) {
        expect(validationFails('business', $type))->toBeTrue();
    }
});

it('accepte les types résidentiels partagés pour la classe event', function () {
    foreach (['studio', 'apartment', 'villa', 'room'] as $type) {
        expect(validationFails('event', $type))->toBeFalse();
    }
});

it('accepte event_hall uniquement pour la classe event', function () {
    expect(validationFails('event', 'event_hall'))->toBeFalse();
    expect(validationFails('residential', 'event_hall'))->toBeTrue();
    expect(validationFails('business', 'event_hall'))->toBeTrue();
});

it('rejette les types business pour la classe event', function () {
    foreach (['office', 'shop', 'warehouse', 'land'] as $type) {
        expect(validationFails('event', $type))->toBeTrue();
    }
});

it('n\'échoue pas sur une usage_class invalide (déjà couverte par sa propre règle required|enum)', function () {
    expect(validationFails('inexistant', 'studio'))->toBeFalse();
});

it('échoue sur un property_type qui n\'existe dans aucune classe', function () {
    expect(validationFails('residential', 'porte-avions'))->toBeTrue();
});
