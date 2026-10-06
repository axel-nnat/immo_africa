<?php

declare(strict_types=1);

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth gérée par le middleware auth:sanctum ; les vérifications
        // métier (participant valide, téléphone vérifié) sont faites
        // explicitement dans le contrôleur, pour garder le format JSON
        // d'erreur cohérent (convention établie depuis l'Étape 1).
        return true;
    }

    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'recipient_id' => [
                'required',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((int) $value === $this->user()?->id) {
                        $fail('Vous ne pouvez pas démarrer une conversation avec vous-même.');
                    }
                },
            ],
        ];
    }
}
