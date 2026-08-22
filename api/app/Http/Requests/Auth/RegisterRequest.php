<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'authentification (auth:sanctum) est déjà vérifiée au niveau de
        // la route ; le contrôleur vérifie en plus que l'utilisateur n'a
        // pas déjà choisi de rôle (une seule complétion possible).
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            // 'admin' volontairement absent : "accès strictement interne"
            // (Tome II 1.2), jamais choisi via l'inscription publique.
            'role' => ['required', Rule::in(['seeker', 'owner', 'agent'])],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }
}
