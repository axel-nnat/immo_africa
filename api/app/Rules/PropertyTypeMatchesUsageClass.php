<?php

namespace App\Rules;

use App\Enums\PropertyType;
use App\Enums\UsageClass;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Vérifie que `property_type` fait partie des types autorisés pour la
 * `usage_class` fournie (docs/decisions/0014). Règle isolée et testée
 * unitairement plutôt que noyée dans le FormRequest — même exigence que
 * ReliabilityScoreService (Tome II 1.5) : une règle métier chiffrée sans
 * test dédié n'est pas acceptable ici.
 *
 * Un bien business ne doit JAMAIS pouvoir porter un type résidentiel, et
 * inversement (critère spécifique explicite du Prompt Maître, Étape 2).
 */
class PropertyTypeMatchesUsageClass implements ValidationRule
{
    public function __construct(
        private readonly ?string $usageClassValue,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $usageClass = UsageClass::tryFrom((string) $this->usageClassValue);

        if ($usageClass === null) {
            // usage_class absent/invalide : sa propre règle le signale déjà
            // séparément, pas la peine de doubler l'erreur ici.
            return;
        }

        if (! is_string($value) || PropertyType::tryFrom($value) === null) {
            $fail('Le type de bien fourni est invalide.');

            return;
        }

        $allowed = PropertyType::valuesFor($usageClass);

        if (! in_array($value, $allowed, true)) {
            $fail(sprintf(
                'Le type de bien "%s" n\'est pas autorisé pour la classe d\'usage "%s".',
                $value,
                $usageClass->label(),
            ));
        }
    }
}
