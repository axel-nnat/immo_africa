<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Étape 4, Lot 4B (Section C.3 du Prompt Maître : "sortie structurée
 * (JSON contraint / function calling) — jamais du texte libre reparsé à
 * la main"). Une seule méthode, volontairement : chaque service appelant
 * (FaqBotService aujourd'hui, l'Étape 10 plus tard) définit son propre
 * schéma pour sa propre tâche — pas de schéma partagé qui finirait par ne
 * clarifier ni servir personne.
 */
interface AiProviderContract
{
    /**
     * @param  array<string, mixed>  $jsonSchema  Schéma JSON Schema standard (type en minuscules) décrivant la sortie attendue.
     * @return array<string, mixed>  Le JSON décodé, conforme au schéma demandé.
     *
     * @throws \RuntimeException si le fournisseur échoue ou renvoie une sortie non exploitable.
     */
    public function extractStructured(string $systemPrompt, string $userMessage, array $jsonSchema): array;
}
