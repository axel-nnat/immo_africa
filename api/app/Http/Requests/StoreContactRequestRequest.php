<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Formulaire public « Être rappelé », sans compte. Le champ `website` est
 * un piège à robots : invisible pour les visiteurs, il doit rester vide.
 */
class StoreContactRequestRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+237[0-9]{9}$/'],
            'message' => ['nullable', 'string', 'max:1000'],
            'listing_id' => ['nullable', 'integer', 'exists:listings,id'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Indiquez votre nom.',
            'name.min' => 'Indiquez votre nom.',
            'phone.required' => 'Indiquez votre numéro.',
            'phone.regex' => 'Le numéro doit comporter 9 chiffres et commencer par 6.',
            'message.max' => 'Votre message est trop long (1 000 caractères au plus).',
            'listing_id.exists' => 'Cette annonce n’existe plus.',
            'website.max' => 'Votre demande n’a pas pu être envoyée.',
        ];
    }
}
