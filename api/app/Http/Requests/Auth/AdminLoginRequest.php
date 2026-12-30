<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Connexion de l'administrateur par mot de passe, pour ne pas dépendre des
 * SMS (simulés tant qu'aucun fournisseur n'est branché).
 */
class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+237[0-9]{9}$/'],
            'password' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Le numéro doit être au format camerounais : +237 suivi de 9 chiffres.',
            'password.required' => 'Indiquez le mot de passe.',
        ];
    }
}
