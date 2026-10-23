<?php

namespace App\Services\Applications;

use App\Models\Application;

/**
 * Encode le tableau 3.4 du Tome II — rien de plus, rien de moins que ce que
 * la source demande :
 *
 *   | Document               | Résident camerounais | Diaspora               |
 *   | CNI ou passeport        | CNI obligatoire       | Passeport obligatoire  |
 *   | Justificatifs revenus   | 3 fiches de paie      | Relevés bancaires 3m   |
 *   | Garant local            | Recommandé            | Obligatoire            |
 *   | Caution                 | 1 à 2 mois            | à déterminer           |
 */
class ApplicationDocumentRequirements
{
    public const ID_DOCUMENT = 'id_document';

    public const INCOME_PROOF = 'income_proof';

    /**
     * @return array{id_document_type: string, income_proof_type: string, guarantor_required: bool}
     */
    public function requirementsFor(bool $isDiaspora): array
    {
        return $isDiaspora
            ? [
                'id_document_type' => 'passeport',
                'income_proof_type' => 'relevés bancaires (3 mois)',
                'guarantor_required' => true,
            ]
            : [
                'id_document_type' => 'CNI',
                'income_proof_type' => '3 fiches de paie',
                'guarantor_required' => false, // recommandé, non bloquant
            ];
    }

    /**
     * @return list<string> Clés des champs manquants ou invalides. Vide = dossier complet.
     */
    public function validate(Application $application): array
    {
        $requirements = $this->requirementsFor((bool) $application->is_diaspora);
        $documents = $application->documents ?? [];
        $guarantor = $application->guarantor_info ?? [];

        $missing = [];

        if (empty($documents[self::ID_DOCUMENT] ?? null)) {
            $missing[] = self::ID_DOCUMENT;
        }

        if (empty($documents[self::INCOME_PROOF] ?? null)) {
            $missing[] = self::INCOME_PROOF;
        }

        if ($requirements['guarantor_required']) {
            $hasGuarantorContact = ! empty($guarantor['full_name'] ?? null)
                && ! empty($guarantor['phone'] ?? null);

            if (! $hasGuarantorContact) {
                $missing[] = 'guarantor_info';
            }
        }

        return $missing;
    }

    public function isComplete(Application $application): bool
    {
        return $this->validate($application) === [];
    }
}
