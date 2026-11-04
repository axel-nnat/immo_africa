<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

/**
 * Auto-découverte Laravel standard (App\Models\Conversation →
 * App\Policies\ConversationPolicy) : aucun enregistrement manuel requis,
 * sauf si l'auto-découverte est désactivée ailleurs dans le projet.
 *
 * Vérifiée manuellement via ->can() dans les contrôleurs (pas
 * $this->authorize()), pour garder le format JSON d'erreur cohérent avec
 * le reste de l'API — convention établie depuis l'Étape 1.
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user->id);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function requestPurge(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
