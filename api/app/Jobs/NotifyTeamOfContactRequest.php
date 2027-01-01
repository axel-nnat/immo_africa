<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ContactRequest;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Message Telegram à l'équipe pour une nouvelle demande « Être rappelé ».
 * Envoyé juste après la réponse au visiteur ; un échec ne bloque rien
 * (la demande reste dans l'administration).
 */
class NotifyTeamOfContactRequest
{
    use Dispatchable;

    public function __construct(private readonly int $contactRequestId) {}

    public function handle(TelegramNotifier $telegram): void
    {
        $contact = ContactRequest::with('listing:id,title,city')->find($this->contactRequestId);
        if ($contact === null) {
            return;
        }

        $lines = [
            '📞 Nouvelle demande de rappel',
            "{$contact->name} · {$contact->phone}",
        ];
        if ($contact->listing !== null) {
            $lines[] = 'Annonce : '.($contact->listing->title ?? "n° {$contact->listing->id}").($contact->listing->city ? " ({$contact->listing->city})" : '');
        }
        if ($contact->message) {
            $lines[] = '« '.mb_substr($contact->message, 0, 300).' »';
        }
        $lines[] = rtrim((string) config('app.url'), '/').'/admin/contacts';

        $telegram->send(implode("\n", $lines));
    }
}
